<?php

namespace App\Console\Commands;

use App\Models\MessageAlert;
use App\Services\Messaging\MessageAlertDispatcher;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** Recupera la salida persistida ante fallos de encolado o reservas abandonadas, sin leer contenido de mensajes. */
class DispatchMessageAlerts extends Command
{
    protected $signature = 'app:dispatch-message-alerts {--limit=100 : Máximo de avisos por ejecución}';

    protected $description = 'Encola avisos privados pendientes sin copiar texto de mensajes al correo.';

    /** Se puede repetir y programar; las reservas vigentes y avisos terminales se excluyen. */
    public function handle(MessageAlertDispatcher $dispatcher): int
    {
        if (! config('tradevector.messaging.email_notices')) {
            $this->info('Los avisos de correo están desactivados.');

            return self::SUCCESS;
        }
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        if ($limit === false) {
            $this->error('El límite debe estar entre 1 y 1000.');

            return self::FAILURE;
        }
        $now = CarbonImmutable::now('UTC');
        $ids = MessageAlert::whereNull('sent_at')->whereNull('suppressed_at')
            ->where(fn ($query) => $query->whereNull('queued_at')->orWhere('queued_at', '<=', $now->subMinutes(5)))
            ->where(fn ($query) => $query->whereNull('lease_until')->orWhere('lease_until', '<=', $now))->orderBy('id')->limit($limit)->pluck('id');
        $count = 0;
        foreach ($ids as $id) {
            if ($dispatcher->enqueue($id)) {
                $count++;
            }
        }
        $this->info('Avisos encolados: '.$count.'.');

        return self::SUCCESS;
    }
}
