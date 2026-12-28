<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Cuentas ficticias para pruebas; el seeder de producción no utiliza esta fábrica.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Hash de una contraseña exclusivamente ficticia, reutilizado para acelerar pruebas.
     */
    protected static ?string $password;

    /**
     * Define una cuenta activa y verificada; no concede roles internos ni perfil de vendedor.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('clave-ficticia-para-pruebas'),
            'status' => AccountStatus::Active,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Permite comprobar la restricción previa a verificar correo.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
