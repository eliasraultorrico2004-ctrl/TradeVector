<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\QueueProbeJob;
use Tests\TestCase;

/** Comprueba una ruta pública real y el ciclo persistido de un trabajo sin servicios externos. */
class InfrastructureTest extends TestCase
{
    use RefreshDatabase;

    /** La portada no depende de tener cuenta y ofrece entrada al registro real. */
    public function test_la_portada_es_publica_y_carga_la_identidad_de_tradevector(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Trade')->assertSee(route('register'))->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    /** Un formulario que puede mostrar datos de acceso no se debe almacenar en caché. */
    public function test_los_formularios_de_autenticacion_no_se_guardan_en_cache(): void
    {
        $this->get(route('login'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    /** Se guarda el trabajo en la tabla real, se recupera y se ejecuta su manejador. */
    public function test_la_cola_de_base_de_datos_persiste_y_ejecuta_un_trabajo(): void
    {
        $queue = Queue::connection('database');
        $queue->push(new QueueProbeJob);
        $this->assertDatabaseCount('jobs', 1);
        $job = $queue->pop();
        $this->assertNotNull($job);
        $job->fire();
        $this->assertTrue(Cache::get('prueba-cola-ejecutada'));
        $this->assertDatabaseCount('jobs', 0);
    }
}
