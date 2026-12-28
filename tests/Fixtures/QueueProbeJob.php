<?php

namespace Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/** Trabajo ficticio usado solo para comprobar persistencia y ejecución del controlador de colas. */
class QueueProbeJob implements ShouldQueue
{
    use Queueable;

    /** Deja una marca no sensible en la caché de la prueba después de ser ejecutado. */
    public function handle(): void
    {
        Cache::put('prueba-cola-ejecutada', true, 60);
    }
}
