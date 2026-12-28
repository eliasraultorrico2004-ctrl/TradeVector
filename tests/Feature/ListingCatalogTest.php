<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Locality;
use App\Models\Subcategory;
use App\Services\Listings\CatalogQuery;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\GeographySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithListings;
use Tests\TestCase;

/** Catálogo nacional, búsqueda literal y exposición pública de los únicos campos autorizados. */
class ListingCatalogTest extends TestCase
{
    use InteractsWithListings, RefreshDatabase;

    /** Catálogo de prueba pequeño salvo el escenario dedicado a la fuente completa. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** La fuente nacional versionada cubre nueve departamentos y no se limita a ciudades del prototipo. */
    public function test_las_referencias_nacionales_son_completas_repetibles_y_no_reactivan_entradas(): void
    {
        $this->seed(GeographySeeder::class);
        $this->seed(GeographySeeder::class);
        $this->assertSame(9, Department::count());
        $this->assertSame(343, Locality::where('code', 'like', '%INEWEB%')->count());
        $this->assertSame(3, Category::count());
        $this->assertSame(24, Subcategory::count());
        foreach (Department::all() as $department) {
            $this->assertTrue($department->localities()->exists());
        }
        $category = Category::first();
        $category->update(['is_active' => false]);
        $this->seed(CatalogSeeder::class);
        $this->assertFalse($category->fresh()->is_active);
    }

    /** Una búsqueda de texto encuentra tildes y mayúsculas sin incluir ofertas pendientes. */
    public function test_buscar_combina_texto_clasificacion_ubicacion_y_precio(): void
    {
        $owner = $this->seller();
        $visible = $this->published($owner, ['title' => 'Teléfono único para búsqueda']);
        $this->listing($owner, ['title' => 'Teléfono pendiente no visible']);
        $revision = $visible->currentRevision;
        $query = app(CatalogQuery::class)->build(['q' => 'TELEFONO UNICO', 'category' => $revision->subcategory->category_id, 'subcategory' => $revision->subcategory_id, 'department' => $revision->locality->department_id, 'locality' => $revision->locality_id, 'min_price' => '1234.56', 'max_price' => '1234,56', 'condition' => 'used']);
        $this->assertSame([$visible->id], $query->pluck('id')->all());
        $this->get(route('catalog.index', ['q' => 'telefono unico']))->assertOk()->assertSee('Teléfono único para búsqueda')->assertDontSee('Teléfono pendiente no visible');
    }

    /** Los comodines se buscan como texto y los precios se ordenan por su entero persistido. */
    public function test_porcentaje_y_guion_bajo_no_amplian_la_busqueda_y_el_orden_de_precio_es_numerico(): void
    {
        $owner = $this->seller();
        $cheap = $this->published($owner, ['title' => 'Oferta con 50% de referencia', 'price' => '9.99']);
        $expensive = $this->published($owner, ['title' => 'Otra oferta de referencia', 'price' => '100']);
        $this->assertSame([$cheap->id], app(CatalogQuery::class)->build(['q' => '%'])->pluck('id')->all());
        $this->assertSame([], app(CatalogQuery::class)->build(['q' => '_'])->pluck('id')->all());
        $this->assertSame([$cheap->id, $expensive->id], app(CatalogQuery::class)->build(['sort' => 'price_asc'])->pluck('id')->all());
    }

    /** La suspensión o deshabilitación de catálogo impide exposición aun conservando una URL anterior. */
    public function test_la_visibilidad_depende_de_cuenta_y_catalogo_habilitados(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $owner->forceFill(['status' => AccountStatus::Suspended])->save();
        $this->get(route('catalog.show', $listing))->assertNotFound();
        $owner->forceFill(['status' => AccountStatus::Active])->save();
        $listing->currentRevision->subcategory->update(['is_active' => false]);
        $this->get(route('catalog.show', $listing))->assertNotFound();
    }

    /** No se exponen email, nombre privado ni bio fuera del perfil mínimo acordado. */
    public function test_el_perfil_publico_no_filtra_datos_privados_de_la_cuenta(): void
    {
        $owner = $this->seller();
        $owner->forceFill(['name' => 'Nombre privado ficticio', 'email' => 'privado@example.invalid'])->save();
        $owner->sellerProfile->update(['bio' => 'Texto privado sin moderación']);
        $this->published($owner);
        $this->get(route('catalog.seller', $owner->sellerProfile))->assertOk()->assertDontSee('privado@example.invalid')->assertDontSee('Nombre privado ficticio')->assertDontSee('Texto privado sin moderación');
    }

    /** La clave foránea compuesta rechaza enlazar una instantánea de otra oferta, incluso por SQL directo. */
    public function test_la_base_impide_asociar_la_revision_actual_de_otro_anuncio(): void
    {
        $first = $this->listing($this->seller());
        $second = $this->listing($this->seller());
        $this->expectException(QueryException::class);
        DB::table('listings')->where('id', $first->id)->update(['current_revision_id' => $second->current_revision_id]);
    }
}
