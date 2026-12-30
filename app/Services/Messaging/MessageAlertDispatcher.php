<?php

namespace App\Services\Messaging;

use App\Jobs\SendMessageAlert;
use App\Models\MessageAlert;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Publica avisos después del commit y permite recuperar de forma explícita fallos o interrupciones de cola. */
class MessageAlertDispatcher
{
    /** Un fallo de infraestructura no cambia el resultado confirmado del envío del mensaje. */
    public function enqueue(int $alertId): bool
    {
        if (! config('tradevector.messaging.email_notices')) {
            return false;
        }
        try {
            $reserved = DB::transaction(function () use ($alertId): bool {
                $alert = MessageAlert::query()->lockForUpdate()->find($alertId);
                $now = CarbonImmutable::now('UTC');
                if (! $alert || $alert->sent_at || $alert->suppressed_at || $alert->lease_until?->isFuture()
                    || ($alert->queued_at && $alert->queued_at->greaterThan($now->subMinutes(5)))) {
                    return false;
                }
                $alert->update(['queued_at' => $now]);

                return true;
            }, 3);
            if (! $reserved) {
                return false;
            }
            // Se despacha después de confirmar la reserva: el driver sync tampoco ejecuta dentro del bloqueo del aviso.
            Bus::dispatch((new SendMessageAlert($alertId))->afterCommit());

            return true;
        } catch (\Throwable $exception) {
            try {
                MessageAlert::whereKey($alertId)->whereNull('sent_at')->whereNull('suppressed_at')->update(['queued_at' => null]);
            } catch (\Throwable) { /* La tarea periódica recuperará la reserva cuando vuelva la base. */
            }
            Log::warning('messaging.alert_enqueue_failed', ['alert_id' => $alertId]);

            return false;
        }
    }
}
