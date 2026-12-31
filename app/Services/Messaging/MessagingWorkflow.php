<?php

namespace App\Services\Messaging;

use App\Models\AuditEvent;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Listing;
use App\Models\Message;
use App\Models\MessageAlert;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\Operations\OperationalGate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Contacto, envío idempotente, lectura y bloqueo con revalidación transaccional de la pareja. */
class MessagingWorkflow
{
    /** Comparte el mismo orden de bloqueo en todas las acciones y en la entrega de avisos. */
    public function __construct(private ConversationAccess $access, private MessagingTransaction $transactions) {}

    /**
     * Crea o recupera la conversación única y persiste su mensaje inicial en la misma transacción.
     * No acepta participantes, vendedor o remitente del cliente; el primer mensaje nunca se pierde.
     */
    public function start(User $actor, Listing $listing, array $input): Conversation
    {
        $data = $this->input($input);

        return $this->transactions->run(function () use ($actor, $listing, $data): Conversation {
            abort_if($listing->seller_id === $actor->id, 422, 'No puedes iniciar una conversación contigo mismo.');
            $users = $this->access->lockAccounts($actor->id, $listing->seller_id);
            $buyer = $users[$actor->id];
            $seller = $users[$listing->seller_id];
            $this->access->operative($buyer);
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->id);
            $conversation = Conversation::where('listing_id', $locked->id)->where('buyer_id', $buyer->id)->lockForUpdate()->first();
            if ($conversation) {
                $this->access->authorize($buyer, $conversation);
                if ($this->replayed($conversation, $buyer, $data)) {
                    return $conversation;
                }
            } else {
                app(OperationalGate::class)->ensureAllowed('contacts');
                $this->access->operative($seller);
                abort_unless(Listing::visible()->whereKey($locked->id)->exists(), 404, 'La oferta ya no está disponible para nuevos contactos.');
                if ($this->access->blocked($buyer->id, $seller->id)) {
                    $this->invalid('No se puede iniciar contacto mientras exista un bloqueo.');
                }
                $recent = Conversation::where('buyer_id', $buyer->id)->where('started_at', '>', CarbonImmutable::now('UTC')->subDay());
                $this->limit($recent, config('tradevector.messaging.new_conversations_24h'), 'started_at', 86400, 'Alcanzaste el límite técnico de nuevos contactos en 24 horas.');
                $now = CarbonImmutable::now('UTC');
                $conversation = Conversation::create(['public_id' => (string) Str::uuid(), 'listing_id' => $locked->id, 'seller_id' => $seller->id, 'buyer_id' => $buyer->id, 'listing_title_snapshot' => $locked->currentRevision->title, 'started_at' => $now, 'last_message_at' => $now]);
                foreach (['buyer' => $buyer->id, 'seller' => $seller->id] as $role => $userId) {
                    ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $userId, 'participant_role' => $role]);
                }
            }
            $this->persist($conversation, $buyer, $seller, $data);

            return $conversation;
        });
    }

    /**
     * Reintentar una clave existente devuelve el mensaje confirmado, incluso si después se bloqueó el contacto.
     * Una nueva escritura exige cuentas operativas, ausencia de bloqueo y límites aún disponibles.
     */
    public function send(User $actor, Conversation $conversation, array $input): Message
    {
        $this->access->authorize($actor, $conversation);
        $data = $this->input($input);

        return $this->transactions->run(function () use ($actor, $conversation, $data): Message {
            $users = $this->access->lockAccounts($conversation->buyer_id, $conversation->seller_id);
            $current = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $sender = $users[$actor->id];
            $this->access->authorize($sender, $current);
            if ($old = $this->replayed($current, $sender, $data)) {
                return $old;
            }

            return $this->persist($current, $sender, $users[$current->otherUserId($sender)], $data);
        });
    }

    /** Bloquea o desbloquea solo la dirección del actor; la pareja queda serializada frente a envíos simultáneos. */
    public function block(User $actor, Conversation $conversation, bool $blocked): void
    {
        $this->access->authorize($actor, $conversation);
        $this->transactions->run(function () use ($actor, $conversation, $blocked): void {
            $users = $this->access->lockAccounts($conversation->buyer_id, $conversation->seller_id);
            $current = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $this->access->authorize($users[$actor->id], $current);
            $otherId = $current->otherUserId($actor);
            if ($blocked) {
                UserBlock::firstOrCreate(['blocker_id' => $actor->id, 'blocked_id' => $otherId], ['created_at' => CarbonImmutable::now('UTC')]);
            } else {
                UserBlock::where('blocker_id', $actor->id)->where('blocked_id', $otherId)->delete();
            }
            $this->audit($actor, $current, $blocked ? 'conversation.blocked' : 'conversation.unblocked');
        });
    }

    /** Solo avanza el cursor propio sobre un mensaje de esa conversación, sin reconocer uno que llegó después. */
    public function markRead(User $actor, Conversation $conversation, int $lastVisibleId): void
    {
        $this->access->authorize($actor, $conversation);
        $this->transactions->run(function () use ($actor, $conversation, $lastVisibleId): void {
            $fresh = User::query()->lockForUpdate()->findOrFail($actor->id);
            $this->access->authorize($fresh, $conversation);
            abort_unless($conversation->messages()->whereKey($lastVisibleId)->exists(), 404);
            ConversationParticipant::where('conversation_id', $conversation->id)->where('user_id', $actor->id)
                ->where(fn ($query) => $query->whereNull('last_read_message_id')->orWhere('last_read_message_id', '<', $lastVisibleId))
                ->update(['last_read_message_id' => $lastVisibleId]);
        });
    }

    /** Aplica texto Unicode normalizado; HTML se conserva como texto y se escapa al representarlo. */
    private function input(array $input): array
    {
        if (isset($input['body']) && is_string($input['body'])) {
            $input['body'] = preg_replace('/^\s+|\s+$/u', '', $input['body']);
        }

        return Validator::make($input, ['body' => ['required', 'string', 'min:1', 'max:'.config('tradevector.messaging.max_length')], 'client_message_id' => ['required', 'uuid'], 'attachments' => ['prohibited']])->validate();
    }

    /** La clave solo identifica un contenido de ese remitente, nunca el de otro participante. */
    private function replayed(Conversation $conversation, User $sender, array $data): ?Message
    {
        $message = $conversation->messages()->where('sender_id', $sender->id)->where('client_message_id', $data['client_message_id'])->first();
        abort_if($message && $message->body !== $data['body'], 409, 'Ese identificador ya confirmó otro texto. Recarga y comprueba el historial antes de crear un envío nuevo.');

        return $message;
    }

    /** Mensaje, última actividad y aviso sin texto se confirman juntos; el fallo de correo nunca revierte el envío. */
    private function persist(Conversation $conversation, User $sender, User $recipient, array $data): Message
    {
        if ($reason = $this->access->unavailable($conversation, $sender, $recipient)) {
            $this->invalid($reason);
        }
        $now = CarbonImmutable::now('UTC');
        $recent = Message::where('sender_id', $sender->id)->where('sent_at', '>', $now->subMinute());
        $this->limit(clone $recent, config('tradevector.messaging.messages_per_minute'), 'sent_at', 60, 'Alcanzaste el límite técnico de mensajes por minuto de tu cuenta.');
        $this->limit($recent->where('conversation_id', $conversation->id), config('tradevector.messaging.conversation_messages_per_minute'), 'sent_at', 60, 'Espera antes de enviar más mensajes en esta conversación.');
        $message = Message::create(['public_id' => (string) Str::uuid(), 'conversation_id' => $conversation->id, 'sender_id' => $sender->id, 'client_message_id' => $data['client_message_id'], 'body' => $data['body'], 'sent_at' => $now]);
        $conversation->fill(['last_message_id' => $message->id, 'last_message_at' => $now]);
        if ($sender->id === $conversation->seller_id && ! $conversation->first_seller_reply_at) {
            $conversation->first_seller_reply_at = $now;
        }
        $conversation->save();
        $alert = MessageAlert::create(['conversation_id' => $conversation->id, 'message_id' => $message->id, 'recipient_id' => $recipient->id, 'created_at' => $now]);
        DB::afterCommit(fn () => app(MessageAlertDispatcher::class)->enqueue($alert->id));

        return $message;
    }

    /** Cuenta filas reales bajo el bloqueo de cuenta y comunica el primer instante de reintento. */
    public function limit($query, int $maximum, string $dateColumn, int $seconds, string $message): void
    {
        if ((clone $query)->count() >= $maximum) {
            $next = CarbonImmutable::parse($query->min($dateColumn), 'UTC')->addSeconds($seconds)->setTimezone('America/La_Paz')->format('d/m/Y H:i:s');
            $this->invalid($message.' Puedes reintentar desde '.$next.' (Bolivia).');
        }
    }

    /** No registra texto de mensajes, motivos de denuncia o datos de contacto. */
    private function audit(User $actor, Conversation $conversation, string $action): void
    {
        AuditEvent::create(['actor_id' => $actor->id, 'action' => $action, 'resource_type' => 'conversation', 'resource_id' => $conversation->id, 'metadata' => [], 'occurred_at' => now()]);
    }

    /** Error recuperable mostrado al remitente sin revelar quién decidió bloquear. */
    private function invalid(string $reason): never
    {
        throw ValidationException::withMessages(['body' => $reason]);
    }
}
