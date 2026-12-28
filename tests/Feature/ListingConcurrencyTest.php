<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Verifica competencia real entre dos procesos sobre una base SQLite temporal independiente. */
class ListingConcurrencyTest extends TestCase
{
    /** Dos envíos liberados por una barrera compiten por una sola plaza; solo uno se confirma. */
    public function test_dos_procesos_no_pueden_superar_el_cupo_de_una_cuenta(): void
    {
        $filesystem = new Filesystem;
        $root = storage_path('framework/testing/concurrency-'.Str::uuid());
        $filesystem->makeDirectory($root, 0755, true);
        touch($root.'/database.sqlite');
        $environment = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $root.'/database.sqlite', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array'];
        $process = fn (string $mode) => new Process([PHP_BINARY, base_path('tests/Fixtures/ConcurrentListingWorker.php'), $root, $mode], base_path(), $environment, timeout: 45);
        $workers = [];
        try {
            $setup = $process('setup');
            $setup->mustRun();
            $workers = [$process('a'), $process('b')];
            foreach ($workers as $worker) {
                $worker->start();
            }
            $deadline = microtime(true) + 15;
            while (! is_file($root.'/ready-a') || ! is_file($root.'/ready-b')) {
                if (microtime(true) > $deadline || ! $workers[0]->isRunning() || ! $workers[1]->isRunning()) {
                    $this->fail('No arrancaron ambos procesos: '.$workers[0]->getErrorOutput().$workers[1]->getErrorOutput());
                }
                usleep(10000);
            }
            file_put_contents($root.'/go', 'continuar');
            $codes = [$workers[0]->wait(), $workers[1]->wait()];
            sort($codes);
            $this->assertSame([0, 2], $codes, implode("\n", array_map(fn (Process $worker) => $worker->getErrorOutput(), $workers)));
            $inspect = $process('inspect');
            $inspect->mustRun();
            $this->assertSame(['listings' => 1, 'requests' => 1], json_decode($inspect->getOutput(), true));
            $this->assertCount(2, $filesystem->allFiles($root.'/media'));
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            // Antes de borrar recursivamente se verifica el destino absoluto y su confinamiento al directorio de pruebas.
            $resolved = realpath($root);
            $allowed = realpath(storage_path('framework/testing'));
            if ($resolved && $allowed && str_starts_with($resolved, $allowed.DIRECTORY_SEPARATOR)) {
                $filesystem->deleteDirectory($resolved);
            }
        }
    }
}
