<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/** Registro público sin asignación de estado, roles ni verificación aportados por el cliente. */
class CreateNewUser implements CreatesNewUsers
{
    /**
     * Valida datos mínimos y crea una cuenta sin perfil ni privilegios internos.
     *
     * @param  array<string, mixed>  $input  Campos del registro; solo persiste nombre, correo y contraseña.
     *
     * @throws ValidationException Si faltan datos, el correo existe o la contraseña no cumple las reglas.
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(12), 'confirmed'],
        ])->validate();

        return User::create($validated);
    }
}
