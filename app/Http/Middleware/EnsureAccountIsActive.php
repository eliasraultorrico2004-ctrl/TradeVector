<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Invalida sesiones de cuentas suspendidas o con cierre solicitado antes de acciones web. */
class EnsureAccountIsActive
{
    /** Permite visitantes y cuentas activas; una cuenta no operativa pierde su sesión actual. */
    public function handle(Request $request, Closure $next): Response
    {
        // Soporte es un canal público por credencial independiente, sin acceso a recursos de la cuenta suspendida.
        if ($request->user() && ! $request->user()->isActive() && ! $request->routeIs('support.*')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Tu cuenta no está habilitada para operar.');
        }

        return $next($request);
    }
}
