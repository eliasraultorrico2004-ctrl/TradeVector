<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/** Arranque común de pruebas funcionales; cada suite declara explícitamente su aislamiento de datos. */
abstract class TestCase extends BaseTestCase
{
    /** Aísla pruebas del backend del manifiesto de frontend; la compilación se verifica por separado. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }
}
