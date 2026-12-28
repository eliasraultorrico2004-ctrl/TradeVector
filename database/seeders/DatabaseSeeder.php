<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/** Prepara referencias estables del proyecto sin crear cuentas ni anuncios ficticios. */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Prepara roles, categorías y ubicaciones; nunca crea credenciales ni privilegios asignados.
     */
    public function run(): void
    {
        $this->call([RoleSeeder::class, CatalogSeeder::class, GeographySeeder::class]);
    }
}
