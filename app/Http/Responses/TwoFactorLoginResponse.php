<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

/** Acredita el desafío TOTP o de recuperación resuelto por Fortify en la sesión actual. */
class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    /** Revalida estado por si la cuenta cambió durante el desafío; no guarda el secreto en sesión. */
    public function toResponse($request)
    {
        $user = $request->user()->refresh();
        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Tu cuenta no está habilitada para operar.');
        }

        $request->session()->put('auth.staff_two_factor', [
            'user_id' => $user->id,
            'secret_fingerprint' => hash('sha256', $user->two_factor_secret),
        ]);

        return $request->wantsJson()
            ? response()->json([], 204)
            : redirect()->intended(Fortify::redirects('login'));
    }
}
