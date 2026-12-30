<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAlert;
use App\Notifications\NewPrivateMessage;
use App\Services\Messaging\ConversationAccess;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** Entrega un aviso sin texto privado, con reserva, revalidación y reintento independiente del mensaje. */
class SendMessageAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public array $backoff = [10, 60, 300];

    /** Solo este ID entra en el payload de cola; nunca un modelo con cuerpo, dirección o datos del interlocutor. */
    public function __construct(public int $alertId) {}

    /**
     * Revalida privacidad al reservar y envía fuera de la transacción para no bloquear cuentas durante SMTP.
     * Una reserva perdida expira; SMTP ambiguo puede duplicar un aviso genérico, pero nunca crea otro mensaje.
     */
    public function handle(ConversationAccess $access): void
    {
        try {
            $candidate = MessageAlert::find($this->alertId);
            if (! $candidate) {
                return;
            }
            $base = Conversation::findOrFail($candidate->conversation_id);
            $delivery = DB::transaction(function () use ($access, $base): ?array {
                $users = $access->lockAccounts($base->buyer_id, $base->seller_id);
                $conversation = Conversation::query()->lockForUpdate()->findOrFail($base->id);
                $alert = MessageAlert::query()->lockForUpdate()->findOrFail($this->alertId);
                $now = CarbonImmutable::now('UTC');
                if ($alert->sent_at || $alert->suppressed_at || $alert->lease_until?->greaterThan($now)) {
                    return null;
                }
                $recipient = $users[$alert->recipient_id];
                $other = $users[$conversation->otherUserId($recipient)];
                $readId = $conversation->participants()->where('user_id', $recipient->id)->value('last_read_message_id') ?? 0;
                $senderId = Message::whereKey($alert->message_id)->value('sender_id');
                if (! config('tradevector.messaging.email_notices') || $senderId === $recipient->id || $readId >= $alert->message_id
                    || $alert->created_at->lessThan($now->subHours(config('tradevector.messaging.notice_max_age_hours')))
                    || $access->unavailable($conversation, $recipient, $other)) {
                    $alert->update(['suppressed_at' => $now, 'lease_until' => null, 'lease_token' => null]);

                    return null;
                }
                $token = (string) Str::uuid();
                $alert->update(['lease_token' => $token, 'lease_until' => $now->addMinutes(2)]);

                return ['recipient' => $recipient, 'token' => $token];
            }, 3);
            if (! $delivery) {
                return;
            }
            try {
                Notification::sendNow($delivery['recipient'], new NewPrivateMessage);
            } catch (\Throwable) {
                MessageAlert::whereKey($this->alertId)->where('lease_token', $delivery['token'])->update(['lease_token' => null, 'lease_until' => null]);
                throw new \RuntimeException('No se pudo entregar el aviso privado #'.$this->alertId.'.');
            }
            MessageAlert::whereKey($this->alertId)->where('lease_token', $delivery['token'])->update(['sent_at' => CarbonImmutable::now('UTC'), 'lease_until' => null, 'lease_token' => null]);
        } catch (\Throwable) {
            // La excepción almacenada por la cola no conserva mensajes, consultas, direcciones o errores completos de SMTP.
            throw new \RuntimeException('No se pudo procesar el aviso privado #'.$this->alertId.'.');
        }
    }

    /** Deja señal recuperable por identificador; el aviso pendiente puede volver a encolarse sin alterar el historial. */
    public function failed(?\Throwable $exception): void
    {
        Log::warning('messaging.alert_delivery_failed', ['alert_id' => $this->alertId]);
    }
}
