<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Respeta el modo mantenimiento antes de arrancar la aplicación.
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Carga las dependencias fijadas por composer.lock.
require __DIR__.'/../vendor/autoload.php';

// Arranca Laravel y entrega la petición al middleware y las rutas del proyecto.
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
