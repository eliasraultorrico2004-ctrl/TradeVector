<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Prepara solo roles internos; nunca crea contraseñas o administradores predeterminados.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
    }
}
