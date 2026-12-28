<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;

/** Carga las tres categorías y veinticuatro códigos confirmados sin reactivar entradas deshabilitadas. */
class CatalogSeeder extends Seeder
{
    /** Un código ya existente conserva su estado operativo; no se borran categorías ni se trasladan ofertas. */
    public function run(): void
    {
        $catalog = [
            'TEC' => ['Tecnología', ['Celulares', 'Computadoras', 'Tablets y lectores electrónicos', 'Componentes y periféricos', 'Audio', 'Televisores y proyectores', 'Consolas y videojuegos físicos', 'Accesorios tecnológicos y wearables']],
            'ROP' => ['Ropa', ['Prendas superiores', 'Pantalones y shorts', 'Vestidos y faldas', 'Abrigos y chaquetas', 'Ropa deportiva', 'Calzado', 'Bolsos y mochilas', 'Accesorios de vestir']],
            'HOG' => ['Artículos para el hogar', ['Muebles', 'Electrodomésticos grandes', 'Electrodomésticos pequeños', 'Cocina y vajilla', 'Decoración', 'Iluminación', 'Textiles del hogar', 'Organización y útiles de limpieza']],
        ];
        foreach ($catalog as $code => [$name, $names]) {
            $category = Category::updateOrCreate(['code' => $code], ['name' => $name, 'position' => array_search($code, array_keys($catalog))]);
            foreach ($names as $position => $label) {
                Subcategory::updateOrCreate(['code' => $code.'-'.str_pad((string) ($position + 1), 2, '0', STR_PAD_LEFT)], ['category_id' => $category->id, 'name' => $label, 'position' => $position]);
            }
        }
    }
}
