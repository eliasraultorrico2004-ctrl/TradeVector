<?php

namespace Database\Factories;

use App\Enums\SellerType;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Perfiles ficticios con propietario explícito para pruebas de aislamiento.
 *
 * @extends Factory<SellerProfile>
 */
class SellerProfileFactory extends Factory
{
    /** Genera únicamente campos implementados en esta fase, sin documentos o domicilios. */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'public_name' => 'Perfil ficticio', 'seller_type' => SellerType::Individual, 'bio' => 'Presentación de prueba.'];
    }
}
