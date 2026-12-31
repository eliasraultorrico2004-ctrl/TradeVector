<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Competencia real entre dos procesos SQLite para contacto, cuotas y un bloqueo mantenido durante otro envío. */
class MessagingConcurrencyTest extends TestCase
{
    /** La unicidad y la clave del mensaje resisten la misma consulta enviada simultáneamente. */
    public function test_dos_contactos_simultaneos_no_duplican_chat_o_mensaje(): void
    {
        $this->race('duplicate', [0, 0], ['conversations' => 1, 'messages' => 1, 'alerts' => 1, 'blocks' => 0]);
    }

    /** Un comprador no supera el último cupo abriendo dos anuncios a la vez. */
    public function test_el_ultimo_cupo_de_contactos_se_serializa_entre_anuncios(): void
    {
        $this->race('quota', [0, 2], ['conversations' => 1, 'messages' => 1, 'alerts' => 1, 'blocks' => 0]);
    }

    /** El envío que encuentra una transacción de bloqueo en curso espera y no se guarda después de su commit. */
    public function test_un_envio_no_atraviesa_un_bloqueo_concurrente_confirmado(): void
    {
        $this->race('block', [0, 2], ['conversations' => 1, 'messages' => 1, 'alerts' => 1, 'blocks' => 1]);
    }

    /** La suspensión real de fase 6 mantiene el bloqueo hasta retirar anuncios; un envío concurrente espera y se rechaza. */
    public function test_un_envio_no_atraviesa_una_suspension_concurrente_confirmada(): void
    {
        $this->race('suspend', [0, 2], ['conversations' => 1, 'messages' => 1, 'alerts' => 1, 'blocks' => 0, 'suspended' => 1, 'removed' => 1]);
    }

    /** Prepara una base y disco propios, coordina barreras y comprueba el resultado confirmado de ambos procesos. */
    private function race(string $scenario, array $expectedCodes, array $expectedRows): void
    {
        $filesystem = new Filesystem;
        $root = storage_path('framework/testing/messaging-'.Str::uuid());
        $filesystem->makeDirectory($root, 0755, true);
        touch($root.'/database.sqlite');
        $environment = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $root.'/database.sqlite', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array', 'MESSAGE_EMAIL_NOTICES' => 'false'];
        $process = fn (string $mode) => new Process([PHP_BINARY, base_path('tests/Fixtures/ConcurrentMessagingWorker.php'), $root, $scenario, $mode], base_path(), $environment, timeout: 45);
        $workers = [];
        try {
            $process('setup')->mustRun();
            $workers = [$process('a'), $process('b')];
            foreach ($workers as $worker) {
                $worker->start();
            }
            $deadline = microtime(true) + 15;
            while (! is_file($root.'/ready-a') || ! is_file($root.'/ready-b')) {
                if (microtime(true) > $deadline || ! $workers[0]->isRunning() || ! $workers[1]->isRunning()) {
                    $this->fail('No arrancaron los procesos de mensajería: '.$workers[0]->getErrorOutput().$workers[1]->getErrorOutput());
                }
                usleep(10000);
            }
            file_put_contents($root.'/go', 'continuar');
            $codes = [$workers[0]->wait(), $workers[1]->wait()];
            sort($codes);
            $this->assertSame($expectedCodes, $codes, implode("\n", array_map(fn (Process $worker) => $worker->getErrorOutput().$worker->getOutput(), $workers)));
            $inspect = $process('inspect');
            $inspect->mustRun();
            $this->assertSame($expectedRows, json_decode($inspect->getOutput(), true));
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            // Se verifica el destino absoluto antes de borrar recursivamente exclusivamente el entorno temporal propio.
            $resolved = realpath($root);
            $allowed = realpath(storage_path('framework/testing'));
            if ($resolved && $allowed && str_starts_with($resolved, $allowed.DIRECTORY_SEPARATOR)) {
                $filesystem->deleteDirectory($resolved);
            }
        }
    }
}
