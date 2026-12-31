<?php

namespace App\Services\Operations;

use App\Enums\Permission;
use App\Models\AuditEvent;
use App\Models\SupportEntry;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Soporte por credencial propia: nunca se usa como prueba automática de identidad de una cuenta. */
class SupportWorkflow
{
    /** Comparte errores de persistencia sin contenidos privados y permisos repetidos por actuación. */
    public function __construct(private OperationAccess $access, private OperationTransaction $transactions) {}

    /** El secreto procede de una sesión generada por servidor; la base solo recibe su hash estándar. */
    public function open(array $input, string $key, string $secret): SupportTicket
    {
        $data = Validator::make($input, ['category' => ['required', Rule::in(['account', 'appeal', 'technical', 'other'])], 'subject' => ['required', 'string', 'min:10', 'max:100'], 'body' => ['required', 'string', 'min:20', 'max:2000']])->validate();

        return $this->transactions->run(function () use ($data, $key, $secret): SupportTicket {
            $old = SupportTicket::where('client_key', $key)->first();
            if ($old) {
                abort_unless(hash_equals($old->access_hash, hash('sha256', $secret)) && $old->subject === $data['subject'] && $old->body === $data['body'] && $old->category === $data['category'], 409);

                return $old;
            }
            $now = CarbonImmutable::now('UTC');

            return SupportTicket::create($data + ['public_id' => (string) Str::uuid(), 'client_key' => $key, 'access_hash' => hash('sha256', $secret), 'status' => 'new', 'version' => 1, 'created_at' => $now, 'updated_at' => $now]);
        });
    }

    /** Toma explícitamente un caso sin desplazar al agente ya asignado; la cola no entrega cuerpos. */
    public function claim(User $actor, SupportTicket $ticket): SupportTicket
    {
        return $this->transactions->run(function () use ($actor, $ticket): SupportTicket {
            $this->access->authorize($actor, Permission::ManageSupport);
            $current = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            abort_unless($current->status !== 'resolved' && (! $current->assigned_to || $current->assigned_to === $actor->id), 403);
            if (! $current->assigned_to) {
                $current->update(['assigned_to' => $actor->id, 'status' => 'assigned', 'version' => $current->version + 1, 'updated_at' => CarbonImmutable::now('UTC')]);
                $this->audit($actor, $current, 'claimed');
            }

            return $current;
        });
    }

    /** Solo el agente asignado obtiene el expediente, incluso si otro administrador conoce la referencia. */
    public function authorizeStaff(User $actor, SupportTicket $ticket): void
    {
        $this->access->authorize($actor, Permission::ManageSupport);
        abort_unless($ticket->assigned_to === $actor->id, 403);
    }

    /**
     * El portador solo añade texto público; el agente puede responder, anotar o cerrar con explicación.
     * Se comprueba el UUID antes de versión para confirmar reintentos; cambiar contenido produce 409.
     */
    public function append(SupportTicket $ticket, array $input, ?User $actor = null): SupportTicket
    {
        $data = Validator::make($input, ['body' => ['required', 'string', 'min:10', 'max:2000'], 'client_key' => ['required', 'uuid'], 'version' => ['required', 'integer', 'min:1'], 'action' => [$actor ? 'required' : 'nullable', Rule::in(['reply', 'note', 'resolve', 'reopen'])]])->validate();

        return $this->transactions->run(function () use ($ticket, $data, $actor): SupportTicket {
            $current = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            if ($actor) {
                $this->authorizeStaff($actor, $current);
            }
            $kind = $actor ? $data['action'] : 'requester';
            $old = $current->entries()->where('client_key', $data['client_key'])->first();
            if ($old) {
                abort_unless($old->actor_id === $actor?->id && $old->kind === $kind && $old->body === $data['body'], 409);

                return $current;
            }
            abort_unless($current->version === (int) $data['version'], 409);
            abort_if($current->status === 'resolved' && $kind !== 'reopen', 409, 'El ticket está cerrado. Abre una nueva consulta si necesitas ampliar la solicitud.');
            abort_if($kind === 'reopen' && $current->status !== 'resolved', 409);
            SupportEntry::create(['support_ticket_id' => $current->id, 'actor_id' => $actor?->id, 'client_key' => $data['client_key'], 'visibility' => $kind === 'note' ? 'internal' : 'public', 'kind' => $kind, 'body' => $data['body'], 'created_at' => CarbonImmutable::now('UTC')]);
            $status = match ($kind) {
                'resolve' => 'resolved', 'reply' => 'waiting', 'requester' => $current->assigned_to ? 'assigned' : 'new', 'reopen' => 'assigned', default => $current->status
            };
            $current->update(['status' => $status, 'version' => $current->version + 1, 'updated_at' => CarbonImmutable::now('UTC')]);
            if ($actor) {
                $this->audit($actor, $current, $kind);
            }

            return $current;
        });
    }

    /** No registra textos, código de acceso o identidad declarada del solicitante. */
    private function audit(User $actor, SupportTicket $ticket, string $action): void
    {
        AuditEvent::create(['actor_id' => $actor->id, 'action' => 'support.'.$action, 'resource_type' => 'support_ticket', 'resource_id' => $ticket->id, 'metadata' => [], 'occurred_at' => now()]);
    }
}
