<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Evita caché de áreas de cuenta y añade cabeceras defensivas sin bloquear recursos locales de Livewire. */
class ResponseSecurityHeaders
{
    /** Los formularios de autenticación y respuestas privadas no deben conservarse en cachés compartidas. */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');
        if ($request->user() || ! $request->is('/')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
