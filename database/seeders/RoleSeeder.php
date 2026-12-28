<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Inserta roles disponibles de forma repetible, sin crear usuarios ni asignar privilegios. */
class RoleSeeder extends Seeder
{
    /** Conserva los códigos estables y actualiza sus etiquetas documentadas. */
    public function run(): void
    {
        foreach (StaffRole::cases() as $role) {
            Role::updateOrCreate(['code' => $role->value], ['name' => $role->label()]);
        }
    }
}
