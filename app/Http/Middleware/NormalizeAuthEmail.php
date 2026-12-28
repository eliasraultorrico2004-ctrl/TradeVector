<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usa una representación estable de email en registro, acceso y recuperación. */
class NormalizeAuthEmail
{
    /** Normaliza solo entradas de texto; la validación sigue rechazando tipos no permitidos. */
    public function handle(Request $request, Closure $next): Response
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        return $next($request);
    }
}
