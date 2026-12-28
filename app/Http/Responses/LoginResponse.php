<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

/** Una entrada con contraseña no certifica haber superado el segundo factor en esa sesión. */
class LoginResponse implements LoginResponseContract
{
    /** Limpia cualquier marca anterior y conserva el destino validado por la sesión de Laravel. */
    public function toResponse($request)
    {
        $request->session()->forget('auth.staff_two_factor');

        return $request->wantsJson()
            ? response()->json(['two_factor' => false])
            : redirect()->intended(Fortify::redirects('login'));
    }
}
