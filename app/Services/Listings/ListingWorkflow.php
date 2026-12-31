<?php

namespace App\Services\Listings;

use App\Enums\ListingStatus;
use App\Enums\ReviewReason;
use App\Models\AuditEvent;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\ListingRevision;
use App\Models\MediaAsset;
use App\Models\ModerationAction;
use App\Models\ReviewRequest;
use App\Models\User;
use App\Services\Operations\OperationalGate;
use App\Support\BobAmount;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Aplica RP-08 a RP-11 con revisiones inmutables, control de versiones y trazabilidad.
 * Orden de bloqueo: cuenta vendedora, anuncio y solicitud. Todas las mutaciones usan ese orden.
 * PostgreSQL serializa por cuenta; SQLite utiliza transacciones IMMEDIATE configuradas por el proyecto.
 */
class ListingWorkflow
{
    /** El procesamiento de archivos se mantiene fuera del bloqueo y se compensa si falla la persistencia. */
    public function __construct(private ListingInput $content, private ImageProcessor $images) {}

    /**
     * Guarda un borrador o envía una versión completa. Reintentar un alta con la misma clave no duplica ofertas.
     * Los cambios publicados se envían a revisión en la misma transacción que retira su visibilidad.
     *
     * @param  array<string, mixed>  $input  Contenido, intención, versión esperada y selección de imágenes actuales.
     *
     * @throws ValidationException Si incumple contenido o cupos; una versión obsoleta responde con HTTP 409.
     */
    public function save(User $actor, ?Listing $listing, array $input, array $photos = []): Listing
    {
        Gate::forUser($actor)->authorize($listing ? 'update' : 'create', $listing ?? Listing::class);
        Validator::make($input, [
            'intent' => ['required', Rule::in(['save', 'submit'])],
            'creation_key' => [$listing ? 'nullable' : 'required', 'uuid'],
            'version' => [$listing ? 'required' : 'nullable', 'integer', 'min:1'],
            'keep_images' => ['sometimes', 'array', 'max:'.config('tradevector.listings.max_images')],
            'keep_images.*' => ['integer', 'distinct'], 'primary_image' => ['nullable', 'string', 'max:20'],
            'accepted_rules' => ($input['intent'] ?? null) === 'submit' ? ['required', 'accepted'] : ['nullable'],
        ])->validate();
        $prepared = $this->images->prepare($photos);
        $used = false;
        try {
            $result = DB::transaction(function () use ($actor, $listing, $input, $prepared, &$used): Listing {
                $used = false;
                $owner = User::query()->lockForUpdate()->findOrFail($actor->id);
                Gate::forUser($owner)->authorize('create', Listing::class);
                if (! $listing) {
                    $existing = Listing::where('seller_id', $owner->id)->where('creation_key', $input['creation_key'])->first();
                    if ($existing) {
                        return $existing;
                    }
                }
                $current = $listing ? $this->lockedListing($listing, (int) $input['version']) : null;
                if ($current) {
                    Gate::forUser($owner)->authorize('update', $current);
                    $this->state($current, [ListingStatus::Draft, ListingStatus::Rejected, ListingStatus::Published, ListingStatus::Paused]);
                    if (in_array($current->status, [ListingStatus::Published, ListingStatus::Paused], true) && $input['intent'] !== 'submit') {
                        abort(409, 'Los cambios de una oferta publicada o pausada deben enviarse a revisión.');
                    }
                }
                $keep = array_map('intval', $input['keep_images'] ?? []);
                $available = $current?->currentRevision?->images()->with('asset')->get()->keyBy('media_asset_id') ?? collect();
                foreach ($keep as $id) {
                    if (! $available->has($id) || $available[$id]->asset->owner_id !== $owner->id) {
                        throw ValidationException::withMessages(['keep_images' => 'Solo puedes conservar fotografías de la revisión actual de tu propio anuncio.']);
                    }
                }
                $complete = $input['intent'] === 'submit';
                $data = $this->content->validate($input, $complete, count($keep) + count($prepared));
                if ($complete) {
                    $this->quota($owner, $current);
                }
                $now = CarbonImmutable::now('UTC');
                $current ??= Listing::create(['public_id' => (string) Str::uuid(), 'seller_id' => $owner->id, 'creation_key' => $input['creation_key'], 'status' => ListingStatus::Draft]);
                $assets = collect($keep)->map(fn (int $id) => $available[$id]->asset);
                $firstNew = null;
                foreach ($prepared as $item) {
                    $asset = MediaAsset::create($item + ['owner_id' => $owner->id, 'created_at' => $now]);
                    $firstNew ??= $asset->id;
                    $assets->push($asset);
                }
                $primary = ($input['primary_image'] ?? '') === 'new' ? $firstNew : (int) ($input['primary_image'] ?? 0);
                if ($primary) {
                    if (! $assets->contains('id', $primary)) {
                        throw ValidationException::withMessages(['primary_image' => 'La imagen principal debe formar parte de las fotos seleccionadas.']);
                    }
                    $assets = $assets->sortBy(fn (MediaAsset $asset) => $asset->id === $primary ? 0 : 1)->values();
                }
                $revision = ListingRevision::create($data + [
                    'listing_id' => $current->id, 'revision_number' => (int) $current->revisions()->max('revision_number') + 1,
                    'created_by' => $owner->id, 'created_at' => $now,
                    'search_text' => Str::ascii(mb_strtolower(($data['title'] ?? '').' '.($data['description'] ?? ''))),
                ]);
                foreach ($assets->values() as $position => $asset) {
                    ListingImage::create(['revision_id' => $revision->id, 'media_asset_id' => $asset->id, 'position' => $position]);
                }
                $current->fill(['current_revision_id' => $revision->id, 'status' => $complete ? ListingStatus::Pending : ListingStatus::Draft, 'version' => $current->version + 1])->save();
                if ($complete) {
                    $this->requestReview($owner, $current, $now);
                }
                $this->audit($owner, $current, $complete ? 'listing.submitted' : 'listing.draft_saved', ['revision_id' => $revision->id]);
                $used = true;

                return $current;
            }, 3);
        } catch (\Throwable $exception) {
            $this->images->discard($prepared);
            throw $exception;
        }
        if (! $used) {
            $this->images->discard($prepared);
        }

        return $result;
    }

    /** Cambia disponibilidad sin alterar revisiones: retirar solicitud, pausar o declarar vendido. */
    public function transition(User $actor, Listing $listing, string $action, int $version): Listing
    {
        return DB::transaction(function () use ($actor, $listing, $action, $version): Listing {
            $owner = User::query()->lockForUpdate()->findOrFail($listing->seller_id);
            $current = $this->lockedListing($listing, $version);
            Gate::forUser($actor->fresh())->authorize('update', $current);
            $now = CarbonImmutable::now('UTC');
            if ($action === 'withdraw') {
                $this->state($current, [ListingStatus::Pending]);
                $request = $current->reviewRequests()->where('status', 'pending')->lockForUpdate()->sole();
                $request->update(['status' => 'withdrawn', 'reason_code' => 'owner_withdrawal', 'reason_text' => 'Solicitud retirada por su propietario.']);
                $target = ListingStatus::Draft;
            } elseif ($action === 'pause') {
                $this->state($current, [ListingStatus::Published]);
                $target = ListingStatus::Paused;
            } elseif ($action === 'sold') {
                $this->state($current, [ListingStatus::Published, ListingStatus::Paused]);
                $target = ListingStatus::Sold;
            } else {
                abort(422, 'Acción no permitida.');
            }
            $current->fill(['status' => $target, 'version' => $current->version + 1, 'closed_at' => $target === ListingStatus::Sold ? $now : null])->save();
            $this->audit($actor, $current, 'listing.'.$action);

            return $current;
        }, 3);
    }

    /**
     * Decide exclusivamente la revisión inspeccionada y pendiente. Las comprobaciones humanas son obligatorias al aprobar.
     * Rechazar o aprobar no puede autorizarse por ser propietario ni omitir una revocación de permisos.
     */
    public function decide(User $actor, ReviewRequest $request, array $input): Listing
    {
        $approved = ($input['decision'] ?? '') === 'approve';
        $rules = [
            'version' => ['required', 'integer', 'min:1'], 'decision' => ['required', Rule::in(['approve', 'reject'])],
            'reason_text' => ['required', 'string', 'min:10', 'max:1000'],
            'reason_code' => [$approved ? 'nullable' : 'required', Rule::enum(ReviewReason::class)],
        ];
        if ($approved) {
            $checks = array_keys(config('tradevector.listings.review_checks'));
            $rules += ['checks' => ['required', 'array', 'size:'.count($checks)], 'checks.*' => ['required', 'distinct', Rule::in($checks)]];
        }
        $data = Validator::make($input, $rules)->validate();

        return DB::transaction(function () use ($actor, $request, $data, $approved): Listing {
            $listing = $request->listing;
            $owner = User::query()->lockForUpdate()->findOrFail($listing->seller_id);
            $current = $this->lockedListing($listing, (int) $data['version']);
            Gate::forUser($actor->fresh())->authorize('review', $current);
            $this->state($current, [ListingStatus::Pending]);
            $pending = ReviewRequest::query()->lockForUpdate()->findOrFail($request->id);
            abort_unless($pending->status === 'pending' && $pending->revision_id === $current->current_revision_id, 409, 'La solicitud ya no está pendiente o su versión cambió.');
            if ($approved) {
                Gate::forUser($owner)->authorize('create', Listing::class);
                $this->validateRevision($current->currentRevision);
                $this->quota($owner, $current, false);
            }
            $now = CarbonImmutable::now('UTC');
            $target = $approved ? ListingStatus::Published : ListingStatus::Rejected;
            $reason = $approved ? 'approved' : $data['reason_code'];
            $pending->update(['status' => $approved ? 'approved' : 'rejected', 'first_decision_at' => $now, 'decided_by' => $actor->id, 'reason_code' => $reason, 'reason_text' => $data['reason_text']]);
            $this->moderation($actor, $current, $pending, $approved ? 'approve' : 'reject', $target, $reason, $data['reason_text']);
            $current->fill(['status' => $target, 'version' => $current->version + 1, 'published_at' => $approved ? $now : $current->published_at])->save();

            return $current;
        }, 3);
    }

    /** Retira o admite revisión de una medida, conservando todas las decisiones anteriores. */
    public function moderate(User $actor, Listing $listing, string $action, array $input): Listing
    {
        $data = Validator::make($input, ['version' => ['required', 'integer', 'min:1'], 'reason_code' => ['required', Rule::enum(ReviewReason::class)], 'reason_text' => ['required', 'string', 'min:10', 'max:1000']])->validate();

        return DB::transaction(function () use ($actor, $listing, $action, $data): Listing {
            $owner = User::query()->lockForUpdate()->findOrFail($listing->seller_id);
            $current = $this->lockedListing($listing, (int) $data['version']);
            Gate::forUser($actor->fresh())->authorize('review', $current);
            $now = CarbonImmutable::now('UTC');
            if ($action === 'remove') {
                $this->state($current, [ListingStatus::Pending, ListingStatus::Published, ListingStatus::Paused]);
                $pending = $current->reviewRequests()->where('status', 'pending')->lockForUpdate()->first();
                $pending?->update(['status' => 'cancelled', 'first_decision_at' => $now, 'decided_by' => $actor->id, 'reason_code' => $data['reason_code'], 'reason_text' => $data['reason_text']]);
                $target = ListingStatus::Removed;
            } elseif ($action === 'reopen') {
                $this->state($current, [ListingStatus::Removed]);
                Gate::forUser($owner)->authorize('create', Listing::class);
                $this->validateRevision($current->currentRevision);
                $this->quota($owner, $current);
                $target = ListingStatus::Pending;
                $pending = $this->requestReview($owner, $current, $now);
            } else {
                abort(422, 'Acción no permitida.');
            }
            $this->moderation($actor, $current, $pending, $action, $target, $data['reason_code'], $data['reason_text']);
            $current->fill(['status' => $target, 'version' => $current->version + 1])->save();

            return $current;
        }, 3);
    }

    /** Solo elimina borradores nunca enviados: no introduce una política de borrado para historial comercial. */
    public function deleteDraft(User $actor, Listing $listing, int $version): void
    {
        $unused = DB::transaction(function () use ($actor, $listing, $version): array {
            User::query()->lockForUpdate()->findOrFail($listing->seller_id);
            $current = $this->lockedListing($listing, $version);
            Gate::forUser($actor->fresh())->authorize('update', $current);
            $this->state($current, [ListingStatus::Draft]);
            abort_if($current->reviewRequests()->exists(), 409, 'Este borrador conserva historial de revisión y no admite eliminación directa.');
            $revisions = $current->revisions()->pluck('id');
            $assets = ListingImage::whereIn('revision_id', $revisions)->pluck('media_asset_id')->unique();
            $current->update(['current_revision_id' => null]);
            ListingImage::whereIn('revision_id', $revisions)->delete();
            ListingRevision::whereIn('id', $revisions)->delete();
            $this->audit($actor, $current, 'listing.draft_deleted');
            $current->delete();
            $unreferenced = MediaAsset::whereIn('id', $assets)->whereNotIn('id', ListingImage::select('media_asset_id'))->get();
            MediaAsset::whereIn('id', $unreferenced->pluck('id'))->delete();

            return $unreferenced->map(fn (MediaAsset $asset) => $asset->only(['original_path', 'derived_path']))->all();
        }, 3);
        // La base se confirma antes de tocar archivos; un fallo de limpieza no puede borrar fotos todavía vinculadas.
        $this->images->discard($unused);
    }

    /** Relee y bloquea el anuncio; detectar formularios antiguos evita sobrescribir cambios o decisiones posteriores. */
    private function lockedListing(Listing $listing, int $version): Listing
    {
        $current = Listing::query()->lockForUpdate()->findOrFail($listing->id);
        abort_unless($current->version === $version, 409, 'El anuncio cambió desde que abriste esta página. Recarga antes de repetir la acción.');

        return $current;
    }

    /** Las transiciones inválidas son conflictos de estado, no permisos adicionales del cliente. */
    private function state(Listing $listing, array $allowed): void
    {
        abort_unless(in_array($listing->status, $allowed, true), 409, 'La acción no está disponible en el estado actual del anuncio.');
    }

    /** Cuenta anuncios una vez y todas las solicitudes de la ventana móvil, incluso las ya retiradas o rechazadas. */
    private function quota(User $owner, ?Listing $listing, bool $countSubmission = true): void
    {
        $limits = config('tradevector.listings');
        $active = Listing::where('seller_id', $owner->id)->whereIn('status', ListingStatus::activeValues())->when($listing, fn ($query) => $query->where('id', '!=', $listing->id))->count();
        if ($active >= $limits['max_active']) {
            throw ValidationException::withMessages(['quota' => 'Ya alcanzaste el cupo de '.$limits['max_active'].' anuncios activos, incluidos pausados y en revisión. Retira una solicitud pendiente o espera a disponer de cupo.']);
        }
        if ($countSubmission) {
            $recent = ReviewRequest::where('requested_by', $owner->id)->where('submitted_at', '>', CarbonImmutable::now('UTC')->subDay());
            if ((clone $recent)->count() >= $limits['max_reviews_24h']) {
                $next = CarbonImmutable::parse($recent->min('submitted_at'), 'UTC')->addDay()->setTimezone('America/La_Paz')->format('d/m/Y H:i:s');
                throw ValidationException::withMessages(['quota' => 'Alcanzaste '.$limits['max_reviews_24h'].' envíos en 24 horas. El primer cupo se libera el '.$next.' (hora de Bolivia).']);
            }
        }
    }

    /** Revalida el catálogo, condición y archivos justo antes de publicar o admitir una revisión de la medida. */
    private function validateRevision(ListingRevision $revision): void
    {
        $revision->load(['subcategory.category', 'locality.department', 'images.asset']);
        $this->content->validate($revision->attributesToArray() + [
            'category_id' => $revision->subcategory?->category_id, 'department_id' => $revision->locality?->department_id,
            'price' => BobAmount::decimal($revision->price_minor),
        ], true, $revision->images->count());
        foreach ($revision->images as $image) {
            if ($image->asset->owner_id !== $revision->listing->seller_id || ! Storage::disk('listing_media')->exists($image->asset->derived_path)) {
                throw ValidationException::withMessages(['photos' => 'Alguna fotografía no está lista o no pertenece al vendedor.']);
            }
        }
    }

    /** Inserta una solicitud nueva sin reutilizar ni borrar consumos anteriores de la ventana. */
    private function requestReview(User $owner, Listing $listing, CarbonImmutable $now): ReviewRequest
    {
        app(OperationalGate::class)->ensureAllowed('submissions');

        return ReviewRequest::create(['listing_id' => $listing->id, 'revision_id' => $listing->current_revision_id, 'requested_by' => $owner->id, 'status' => 'pending', 'submitted_at' => $now]);
    }

    /** Registra responsable, estados y motivo dentro de la misma transacción que la decisión. */
    private function moderation(User $actor, Listing $listing, ?ReviewRequest $request, string $action, ListingStatus $target, string $reason, string $text): void
    {
        ModerationAction::create(['actor_id' => $actor->id, 'listing_id' => $listing->id, 'review_request_id' => $request?->id, 'action' => $action, 'from_status' => $listing->status->value, 'to_status' => $target->value, 'reason_code' => $reason, 'reason_text' => $text, 'occurred_at' => CarbonImmutable::now('UTC')]);
        $this->audit($actor, $listing, 'listing.'.$action, ['review_request_id' => $request?->id]);
    }

    /** No duplica descripciones o fotos en logs; solo referencias y estado para trazabilidad. */
    private function audit(User $actor, Listing $listing, string $action, array $metadata = []): void
    {
        // Conserva la convención temporal de la auditoría de cuentas; las decisiones comerciales usan UTC explícito.
        AuditEvent::create(['actor_id' => $actor->id, 'action' => $action, 'resource_type' => 'listing', 'resource_id' => $listing->id, 'metadata' => $metadata + ['version' => $listing->version], 'occurred_at' => now()]);
    }
}
