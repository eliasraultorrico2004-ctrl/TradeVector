<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Locality;
use Illuminate\Database\Seeder;

/** Importa la instantánea nacional del INE, sin depender de una consulta de red durante el despliegue. */
class GeographySeeder extends Seeder
{
    /** Conserva códigos propios y estados operativos; la procedencia completa está junto al JSON versionado. */
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/bolivia-localidades.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($data['departments'] as $row) {
            $department = Department::updateOrCreate(['code' => $row['code']], ['name' => $row['name']]);
            foreach ($row['localities'] as $locality) {
                Locality::updateOrCreate(['code' => $locality['code']], ['department_id' => $department->id, 'name' => $locality['name']]);
            }
        }
    }
}
