<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Acreditación común del desafío vigente para páginas internas y derivados de revisión. */
final class StaffSession
{
    /** Una marca anterior a activar o rotar el secreto no concede acceso al recurso privado. */
    public static function confirmed(Request $request): bool
    {
        // Releer impide conservar una acreditación si el secreto se rotó después de cargar la sesión de esta petición.
        $user = $request->user()?->fresh();
        if (! $user?->hasEnabledTwoFactorAuthentication()) {
            return false;
        }
        $assurance = $request->session()->get('auth.staff_two_factor', []);

        return ($assurance['user_id'] ?? null) === $user->id
            && hash_equals(hash('sha256', $user->two_factor_secret), (string) ($assurance['secret_fingerprint'] ?? ''));
    }
}
