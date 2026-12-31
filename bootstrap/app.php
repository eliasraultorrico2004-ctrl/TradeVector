<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Http\Middleware\ResponseSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // El estado de cuenta se comprueba también al invocar rutas de Fortify y Livewire.
        $middleware->appendToGroup('web', EnsureAccountIsActive::class);
        $middleware->appendToGroup('web', ResponseSecurityHeaders::class);
        $middleware->alias(['staff.two-factor' => RequireStaffTwoFactor::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // El código de soporte es una credencial: no conservarlo como old input ante errores de validación.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'access_code']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
