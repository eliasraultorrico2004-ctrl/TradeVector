<?php

namespace App\Services\Messaging;

use App\Enums\ReportReason;
use App\Models\AuditEvent;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\Report;
use App\Models\ReportAction;
use App\Models\ReportEvaluation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Recepción repetible y revisión de evidencia mínima, sin abrir conversaciones a personal ajeno. */
class ReportWorkflow
{
    /** Comparte cuentas y bloqueos con la mensajería; las acciones de caso no registran texto privado en auditoría. */
    public function __construct(private ConversationAccess $access, private MessagingTransaction $transactions, private MessagingWorkflow $messages) {}

    /** Solo un participante puede denunciar un mensaje ajeno de su conversación, aunque exista un bloqueo. */
    public function message(User $actor, Message $message, array $input): Report
    {
        $conversation = $message->conversation;
        $this->access->authorize($actor, $conversation);
        $data = $this->input($input);

        return $this->transactions->run(function () use ($actor, $message, $conversation, $data): Report {
            $users = $this->access->lockAccounts($conversation->buyer_id, $conversation->seller_id);
            $current = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->access->authorize($users[$actor->id], $current);
            abort_if($message->sender_id === $actor->id, 422, 'No puedes denunciar tu propio mensaje.');
            $existing = Report::where('reporter_id', $actor->id)->where('message_id', $message->id)->whereIn('status', ['new', 'assigned'])->first();
            if ($existing) {
                return $existing;
            }

            return $this->create($actor, $data + ['subject_user_id' => $message->sender_id, 'message_id' => $message->id, 'target_type' => 'message']);
        });
    }

    /** Conserva la revisión publicada que vio el denunciante; una edición concurrente exige volver a inspeccionar. */
    public function listing(User $actor, Listing $listing, array $input): Report
    {
        $data = $this->input($input);
        $revisionId = Validator::make($input, ['listing_revision_id' => ['required', 'integer', 'min:1']])->validate()['listing_revision_id'];

        return $this->transactions->run(function () use ($actor, $listing, $data, $revisionId): Report {
            $users = $this->access->lockAccounts($actor->id, $listing->seller_id);
            $this->access->operative($users[$actor->id]);
            abort_if($listing->seller_id === $actor->id, 422, 'No puedes denunciar tu propio anuncio.');
            $current = Listing::query()->lockForUpdate()->findOrFail($listing->id);
            $existing = Report::where('reporter_id', $actor->id)->where('listing_id', $current->id)->whereIn('status', ['new', 'assigned'])->first();
            if ($existing) {
                return $existing;
            }
            abort_unless(Listing::visible()->whereKey($current->id)->exists(), 404);
            abort_unless($current->current_revision_id === (int) $revisionId, 409, 'La oferta cambió desde que abriste el formulario.');

            return $this->create($actor, $data + ['subject_user_id' => $current->seller_id, 'listing_id' => $current->id, 'listing_revision_id' => $current->current_revision_id, 'target_type' => 'listing']);
        });
    }

    /** Tomar un caso es explícito y auditable; no divulga evidencia antes de comprobar asignación y conflictos. */
    public function claim(User $actor, Report $report): Report
    {
        return $this->transactions->run(function () use ($actor, $report): Report {
            $current = Report::query()->lockForUpdate()->findOrFail($report->id);
            Gate::forUser($actor->fresh())->authorize('claim', $current);
            if ($current->status === 'assigned') {
                return $current;
            }
            $current->update(['status' => 'assigned', 'assigned_to' => $actor->id, 'assigned_at' => CarbonImmutable::now('UTC')]);
            $this->action($actor, $current, 'claim', 'new', 'assigned', 'Caso tomado para revisar exclusivamente la evidencia denunciada.');

            return $current;
        });
    }

    /**
     * Autoriza y audita antes de obtener un único mensaje o una única revisión de anuncio.
     * No devuelve identidad del denunciante, datos de cuenta ni el resto del chat.
     */
    public function evidence(User $actor, Report $report): array
    {
        return DB::transaction(function () use ($actor, $report): array {
            $current = $this->authorizeEvidence($actor, $report);
            if ($current->target_type === 'message') {
                $message = $current->message()->firstOrFail(['id', 'body', 'sent_at']);

                return ['report' => $current, 'type' => 'message', 'body' => $message->body, 'sentAt' => $message->sent_at, 'details' => $current->details];
            }
            $revision = $current->listingRevision()->with(['images.asset', 'subcategory.category', 'locality.department'])->firstOrFail();

            return ['report' => $current, 'type' => 'listing', 'revision' => $revision, 'details' => $current->details];
        }, 3);
    }

    /** Mismo control por caso para cada fotografía de evidencia; no concede acceso a la ruta privada general. */
    public function authorizeEvidence(User $actor, Report $report, ?int $assetId = null): Report
    {
        $current = Report::query()->lockForUpdate()->findOrFail($report->id);
        Gate::forUser($actor->fresh())->authorize('evidence', $current);
        AuditEvent::create(['actor_id' => $actor->id, 'action' => 'report.evidence_viewed', 'resource_type' => 'report', 'resource_id' => $current->id, 'metadata' => ['target_type' => $current->target_type, 'asset_id' => $assetId], 'occurred_at' => now()]);

        return $current;
    }

    /**
     * Las restricciones temporales son reversibles solo desde su caso asignado.
     * Cerrar exige restaurar primero una restricción propia: no se deja una prohibición sin caso operativo para levantarla.
     */
    public function decide(User $actor, Report $report, array $input): Report
    {
        $data = Validator::make($input, ['action' => ['required', Rule::in(['triage', 'resolve', 'dismiss', 'restrict', 'restore'])], 'note' => ['required', 'string', 'min:10', 'max:1000'], 'priority' => ['required_if:action,triage', 'nullable', Rule::in(['low', 'normal', 'high', 'critical'])]])->validate();

        return $this->transactions->run(function () use ($actor, $report, $data): Report {
            $conversation = null;
            if ($report->message_id) {
                $base = $report->message->conversation;
                $this->access->lockAccounts($base->buyer_id, $base->seller_id);
                $conversation = Conversation::query()->lockForUpdate()->findOrFail($base->id);
            }
            $current = Report::query()->lockForUpdate()->findOrFail($report->id);
            Gate::forUser($actor->fresh())->authorize('evidence', $current);
            $target = $current->status;
            if ($data['action'] === 'triage') {
                // La primera evaluación es distinta de tomar el caso y no se reescribe al corregir otras actuaciones.
                abort_if($current->evaluation()->exists(), 409, 'Este caso ya tiene primera evaluación registrada.');
                ReportEvaluation::create(['report_id' => $current->id, 'actor_id' => $actor->id, 'priority' => $data['priority'], 'evaluated_at' => CarbonImmutable::now('UTC')]);
            } elseif (in_array($data['action'], ['restrict', 'restore'], true)) {
                abort_unless($conversation, 422, 'La medida de contacto solo corresponde a un mensaje denunciado.');
                if ($data['action'] === 'restrict') {
                    abort_if($conversation->restricted_at && $conversation->restricted_report_id !== $current->id, 409, 'Existe una medida de otro caso que no puedes sustituir.');
                    $conversation->fill(['restricted_at' => CarbonImmutable::now('UTC'), 'restricted_by' => $actor->id, 'restricted_report_id' => $current->id, 'restriction_reason' => $data['note']])->save();
                } else {
                    abort_unless($conversation->restricted_report_id === $current->id, 409, 'La restricción no pertenece a este caso.');
                    $conversation->fill(['restricted_at' => null, 'restricted_by' => null, 'restricted_report_id' => null, 'restriction_reason' => null])->save();
                }
            } else {
                abort_if($conversation && $conversation->restricted_report_id === $current->id, 409, 'Restaura el contacto antes de cerrar este caso o conserva el caso abierto mientras se tramitan otras medidas.');
                abort_unless($current->evaluation()->exists(), 409, 'Registra primero una evaluación con prioridad.');
                $target = $data['action'] === 'resolve' ? 'resolved' : 'dismissed';
                $current->update(['status' => $target, 'resolved_at' => CarbonImmutable::now('UTC')]);
            }
            $this->action($actor, $current, $data['action'], 'assigned', $target, $data['note']);

            return $current;
        });
    }

    /** Datos de denuncia con límites explícitos; no se admiten objetivos o actores desde esos campos. */
    private function input(array $input): array
    {
        return Validator::make($input, ['reason_code' => ['required', Rule::enum(ReportReason::class)], 'details' => ['required', 'string', 'min:10', 'max:1000']])->validate();
    }

    /** La cuenta bloqueada transaccionalmente serializa el cupo y el índice parcial impide duplicados abiertos. */
    private function create(User $actor, array $data): Report
    {
        $recent = Report::where('reporter_id', $actor->id)->where('created_at', '>', CarbonImmutable::now('UTC')->subDay());
        $this->messages->limit($recent, config('tradevector.messaging.reports_24h'), 'created_at', 86400, 'Alcanzaste el límite técnico de reportes de las últimas 24 horas.');

        return Report::create($data + ['public_id' => (string) Str::uuid(), 'reporter_id' => $actor->id, 'status' => 'new', 'created_at' => CarbonImmutable::now('UTC')]);
    }

    /** Las notas quedan cifradas en el caso; los metadatos de auditoría no copian evidencia ni notas. */
    private function action(User $actor, Report $report, string $action, string $from, string $to, string $note): void
    {
        ReportAction::create(['report_id' => $report->id, 'actor_id' => $actor->id, 'action' => $action, 'from_status' => $from, 'to_status' => $to, 'note' => $note, 'occurred_at' => CarbonImmutable::now('UTC')]);
        AuditEvent::create(['actor_id' => $actor->id, 'action' => 'report.'.$action, 'resource_type' => 'report', 'resource_id' => $report->id, 'metadata' => ['from' => $from, 'to' => $to], 'occurred_at' => now()]);
    }
}
