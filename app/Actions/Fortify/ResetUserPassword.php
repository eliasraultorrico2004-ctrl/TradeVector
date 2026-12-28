<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/** Actualiza una contraseña solo después de que el broker valide el enlace de recuperación. */
class ResetUserPassword implements ResetsUserPasswords
{
    /**
     * Restablece la contraseña de una cuenta cuyo token ya validó el broker de Fortify.
     * El cast calcula el hash; rotar remember_token invalida accesos persistentes previos.
     *
     * @param  array<string, mixed>  $input  Contraseña nueva y su confirmación.
     *
     * @throws ValidationException Si la contraseña incumple las reglas o no coincide la confirmación.
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, ['password' => ['required', 'string', Password::min(12), 'confirmed']])->validate();

        DB::transaction(function () use ($user, $input): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $lockedUser->forceFill(['password' => $input['password'], 'remember_token' => Str::random(60)])->save();

            // En el controlador de sesiones usado por el proyecto se revocan también sesiones existentes.
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->where('user_id', $lockedUser->id)->delete();
            }
        });
    }
}
