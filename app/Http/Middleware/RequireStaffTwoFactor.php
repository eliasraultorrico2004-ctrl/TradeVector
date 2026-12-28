<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Exige 2FA configurado y un desafío superado en esta sesión para las áreas internas. */
class RequireStaffTwoFactor
{
    /** Una sesión previa a activar o rotar 2FA no adquiere acceso administrativo automáticamente. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('security')->with('notice', 'Activa y confirma la autenticación de dos factores para acceder al área interna.');
        }

        $assurance = $request->session()->get('auth.staff_two_factor', []);
        if (($assurance['user_id'] ?? null) !== $user->id
            || ! hash_equals(hash('sha256', $user->two_factor_secret), (string) ($assurance['secret_fingerprint'] ?? ''))) {
            return response()->view('auth.staff-session-required', [], 403);
        }

        return $next($request);
    }
}
