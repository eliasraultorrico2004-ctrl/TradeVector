<?php

namespace App\Services\Operations;

use App\Enums\Permission;
use App\Models\AuditEvent;
use App\Models\OperationAction;
use App\Models\OperationalIncident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Registro y contención explícitos; una pausa de admisión no promete detener todos los efectos de un incidente. */
class IncidentWorkflow
{
    /** Las medidas exigen permiso operativo, 2FA y persistencia sin volcar notas privadas. */
    public function __construct(private OperationAccess $access, private OperationTransaction $transactions) {}

    /** Abre un registro interno con gravedad y explicación; no lo publica ni envía alertas externas. */
    public function open(User $actor, array $input): OperationalIncident
    {
        $data = Validator::make($input, ['client_key' => ['required', 'uuid'], 'title' => ['required', 'string', 'min:10', 'max:100'], 'severity' => ['required', Rule::in(['low', 'normal', 'high', 'critical'])], 'note' => ['required', 'string', 'min:10', 'max:2000']])->validate();

        return $this->transactions->run(function () use ($actor, $data): OperationalIncident {
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $this->access->authorize($actor, Permission::ManageOperations);
            $old = OperationalIncident::where('created_by', $actor->id)->where('client_key', $data['client_key'])->first();
            if ($old) {
                abort_unless($old->title === $data['title'] && $old->severity === $data['severity'] && $old->actions()->first()?->note === $data['note'], 409);

                return $old;
            }
            $now = CarbonImmutable::now('UTC');
            $incident = OperationalIncident::create(['public_id' => (string) Str::uuid(), 'client_key' => $data['client_key'], 'title' => $data['title'], 'severity' => $data['severity'], 'status' => 'open', 'version' => 1, 'created_by' => $actor->id, 'created_at' => $now, 'updated_at' => $now]);
            $this->record($actor, 'open', $data['note'], $incident);

            return $incident;
        });
    }

    /** Contener conserva necesidad de corrección; resolver exige contención previa, reabrir conserva historial. */
    public function change(User $actor, OperationalIncident $incident, array $input): void
    {
        $data = Validator::make($input, ['version' => ['required', 'integer', 'min:1'], 'action' => ['required', Rule::in(['contain', 'resolve', 'reopen'])], 'note' => ['required', 'string', 'min:10', 'max:2000']])->validate();
        $this->transactions->run(function () use ($actor, $incident, $data): void {
            $this->access->authorize($actor, Permission::ManageOperations);
            $current = OperationalIncident::query()->lockForUpdate()->findOrFail($incident->id);
            abort_unless($current->version === (int) $data['version'], 409);
            $expected = match ($data['action']) {
                'contain' => 'open', 'resolve' => 'contained', 'reopen' => 'resolved'
            };
            abort_unless($current->status === $expected, 409);
            $current->update(['status' => match ($data['action']) {
                'contain' => 'contained', 'resolve' => 'resolved', 'reopen' => 'open'
            }, 'version' => $current->version + 1, 'updated_at' => CarbonImmutable::now('UTC')]);
            $this->record($actor, $data['action'], $data['note'], $current, ['from' => $expected, 'to' => $current->status]);
        });
    }

    /** Bloquea solo la admisión elegida; no modifica cupos confirmados ni disponibilidad de anuncios existentes. */
    public function pause(User $actor, array $input): void
    {
        $data = Validator::make($input, ['version' => ['required', 'integer', 'min:1'], 'submissions_paused' => ['required', 'boolean'], 'contacts_paused' => ['required', 'boolean'], 'note' => ['required', 'string', 'min:10', 'max:1000']])->validate();
        $this->transactions->run(function () use ($actor, $data): void {
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $this->access->authorize($actor, Permission::ManageOperations);
            $state = DB::table('operational_states')->where('id', 1)->lockForUpdate()->firstOrFail();
            abort_unless($state->version === (int) $data['version'], 409);
            DB::table('operational_states')->where('id', 1)->update(['submissions_paused' => (bool) $data['submissions_paused'], 'contacts_paused' => (bool) $data['contacts_paused'], 'version' => $state->version + 1]);
            $this->record($actor, 'admission_changed', $data['note'], context: ['from' => ['submissions_paused' => (bool) $state->submissions_paused, 'contacts_paused' => (bool) $state->contacts_paused], 'to' => ['submissions_paused' => (bool) $data['submissions_paused'], 'contacts_paused' => (bool) $data['contacts_paused']]]);
        });
    }

    /** Motivo cifrado en historial y auditoría por ID, nunca cuerpo en logs o metadatos. */
    private function record(User $actor, string $action, string $note, ?OperationalIncident $incident = null, array $context = []): void
    {
        $entry = OperationAction::create(['operational_incident_id' => $incident?->id, 'actor_id' => $actor->id, 'action' => $action, 'note' => $note, 'context' => $context, 'occurred_at' => CarbonImmutable::now('UTC')]);
        AuditEvent::create(['actor_id' => $actor->id, 'action' => 'operations.'.$action, 'resource_type' => 'operation_action', 'resource_id' => $entry->id, 'metadata' => ['incident_id' => $incident?->id], 'occurred_at' => now()]);
    }
}
