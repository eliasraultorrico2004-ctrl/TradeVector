<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\ReviewRequest;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithListings;
use Tests\TestCase;

/** Contratos HTTP reales de publicación, revisiones y límites entre cuentas. */
class ListingPublicationTest extends TestCase
{
    use InteractsWithListings, RefreshDatabase;

    /** Aísla archivos y referencias antes de cada escenario de dominio. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** Un tercero no puede elegir vendedor, estado o privilegios desde un alta válida. */
    public function test_el_alta_crea_una_revision_y_solicitud_sin_confiar_en_campos_privilegiados(): void
    {
        $owner = $this->seller();
        $other = $this->seller();
        $this->actingAs($owner)->post(route('listings.store'), $this->offer(['seller_id' => $other->id, 'status' => 'published', 'photos' => [UploadedFile::fake()->image('foto.png')]]))->assertRedirect();
        $listing = Listing::sole();
        $this->assertSame($owner->id, $listing->seller_id);
        $this->assertSame(ListingStatus::Pending, $listing->status);
        $this->assertSame(123456, $listing->currentRevision->price_minor);
        $this->assertDatabaseCount('review_requests', 1);
        $this->assertDatabaseCount('listing_revisions', 1);
        $this->assertSame('BOB', $listing->currentRevision->currency);
    }

    /** Reenviar el mismo formulario de creación no consume dos solicitudes ni deja fotos huérfanas. */
    public function test_reintentar_un_alta_con_la_misma_clave_es_idempotente(): void
    {
        $owner = $this->seller();
        $input = $this->offer();
        foreach ([1, 2] as $attempt) {
            $this->actingAs($owner)->post(route('listings.store'), $input + ['photos' => [UploadedFile::fake()->image('foto.png')]])->assertRedirect();
        }
        $this->assertDatabaseCount('listings', 1);
        $this->assertDatabaseCount('review_requests', 1);
        $this->assertCount(2, Storage::disk('listing_media')->allFiles());
    }

    /** Un borrador incompleto se guarda pero no aparece públicamente ni consume cupo de revisiones. */
    public function test_el_borrador_incompleto_se_puede_guardar_sin_publicarlo(): void
    {
        $this->actingAs($this->seller())->post(route('listings.store'), ['intent' => 'save', 'creation_key' => (string) Str::uuid()])->assertRedirect();
        $listing = Listing::sole();
        $this->assertSame(ListingStatus::Draft, $listing->status);
        $this->assertDatabaseCount('review_requests', 0);
        auth()->logout();
        $this->get(route('catalog.show', $listing))->assertNotFound();
    }

    /** Se necesitan cuenta verificada y perfil, sin privilegios especiales para administración. */
    public function test_no_se_publica_sin_verificacion_o_sin_perfil(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get(route('listings.create'))->assertRedirect(route('verification.notice'));
        $this->actingAs(User::factory()->create())->post(route('listings.store'), $this->offer())->assertForbidden();
    }

    /** La existencia independiente de cada identificador no valida una pareja categoría-subcategoría. */
    public function test_una_subcategoria_ajena_a_la_categoria_se_rechaza_y_limpia_archivos(): void
    {
        $wrong = Subcategory::where('code', 'ROP-01')->sole();
        $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['subcategory_id' => $wrong->id, 'photos' => [UploadedFile::fake()->image('foto.png')]]))->assertSessionHasErrors('subcategory_id');
        $this->assertDatabaseCount('listings', 0);
        $this->assertSame([], Storage::disk('listing_media')->allFiles());
    }

    /** Los importes con más de dos decimales nunca se redondean al persistir. */
    public function test_un_precio_ambiguo_no_se_guarda(): void
    {
        $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['price' => '12.345', 'photos' => [UploadedFile::fake()->image('foto.png')]]))->assertSessionHasErrors('price');
        $this->assertDatabaseCount('listings', 0);
    }

    /** No se admite envío sin imágenes ni una condición de reacondicionado en ropa. */
    public function test_las_fotos_y_la_condicion_se_validan_en_servidor(): void
    {
        $owner = $this->seller();
        $this->actingAs($owner)->post(route('listings.store'), $this->offer())->assertSessionHasErrors('photos');
        $sub = Subcategory::where('code', 'ROP-01')->sole();
        $this->post(route('listings.store'), $this->offer(['category_id' => $sub->category_id, 'subcategory_id' => $sub->id, 'condition' => 'refurbished', 'photos' => [UploadedFile::fake()->image('foto.png')]]))->assertSessionHasErrors('condition');
    }

    /** Conocer un UUID ajeno no permite ni abrir el editor ni cambiar disponibilidad. */
    public function test_los_anuncios_solo_pueden_editarse_por_su_propietario(): void
    {
        $listing = $this->listing($this->seller());
        $this->actingAs($this->seller())->get(route('listings.edit', $listing))->assertNotFound();
        $this->put(route('listings.update', $listing), $this->offer(['version' => $listing->version]))->assertNotFound();
        $this->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'withdraw'])->assertNotFound();
    }

    /** La foto de otro anuncio o cuenta no se puede adjuntar usando su identificador. */
    public function test_no_se_pueden_reutilizar_imagenes_ajenas(): void
    {
        $foreign = $this->listing($this->seller());
        $asset = $foreign->currentRevision->images()->sole()->media_asset_id;
        $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['keep_images' => [$asset]]))->assertSessionHasErrors('keep_images');
    }

    /** Editar publicado crea otra instantánea y retira ficha e imagen anterior hasta nueva aprobación. */
    public function test_una_edicion_publicada_exige_otra_revision_y_retira_visibilidad(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $old = $listing->currentRevision;
        $image = $old->images()->with('asset')->sole();
        $this->get(route('catalog.show', $listing))->assertOk();
        $this->actingAs($owner)->put(route('listings.update', $listing), $this->offer(['version' => $listing->version, 'title' => 'Teléfono corregido de prueba', 'keep_images' => [$image->media_asset_id]]))->assertRedirect();
        $this->assertSame('Teléfono ficticio de prueba', $old->fresh()->title);
        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);
        $this->assertDatabaseCount('listing_revisions', 2);
        auth()->logout();
        $this->get(route('catalog.show', $listing))->assertNotFound()->assertDontSee('Teléfono ficticio de prueba');
        $this->get(route('listing-images.show', ['listing' => $listing, 'asset' => $image->asset->public_id]))->assertNotFound();
    }

    /** Una revisión ya pendiente debe retirarse antes de editar; así no cambia la instantánea del moderador. */
    public function test_no_se_sustituye_el_contenido_mientras_esta_en_revision(): void
    {
        $owner = $this->seller();
        $listing = $this->listing($owner);
        $this->actingAs($owner)->put(route('listings.update', $listing), $this->offer(['version' => $listing->version]))->assertStatus(409);
        $this->assertDatabaseCount('listing_revisions', 1);
    }

    /** El mismo formulario de estado no puede aplicarse de nuevo después de otra acción. */
    public function test_una_version_obsoleta_no_aplica_otra_transicion(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $this->actingAs($owner)->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'pause'])->assertRedirect();
        $this->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'sold'])->assertStatus(409);
        $this->assertSame(ListingStatus::Paused, $listing->fresh()->status);
    }

    /** Vendido es terminal aunque el propietario vuelva a enviar contenido completo. */
    public function test_un_vendido_no_se_reactiva(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $this->actingAs($owner)->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'sold'])->assertRedirect();
        $this->put(route('listings.update', $listing), $this->offer(['version' => $listing->fresh()->version]))->assertStatus(409);
    }

    /** Se admite borrar un borrador nuevo, pero no borrar historial retirando primero una solicitud. */
    public function test_el_borrado_directo_se_limita_a_borradores_sin_envios(): void
    {
        $owner = $this->seller();
        $draft = $this->listing($owner, ['intent' => 'save']);
        $this->actingAs($owner)->delete(route('listings.destroy', $draft), ['version' => $draft->version])->assertRedirect();
        $this->assertDatabaseCount('listings', 0);
        $this->assertSame([], Storage::disk('listing_media')->allFiles());
        $listing = $this->listing($owner);
        $this->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'withdraw'])->assertRedirect();
        $this->delete(route('listings.destroy', $listing), ['version' => $listing->fresh()->version])->assertStatus(409);
        $this->assertDatabaseCount('review_requests', 1);
    }

    /** El reenvío de un anuncio activo no consume dos plazas del cupo simultáneo. */
    public function test_los_anuncios_activos_no_se_cuentan_dos_veces_al_reenviar(): void
    {
        config(['tradevector.listings.max_active' => 1]);
        $owner = $this->seller();
        $listing = $this->published($owner);
        $photo = $listing->currentRevision->images()->sole();
        $this->actingAs($owner)->put(route('listings.update', $listing), $this->offer(['version' => $listing->version, 'keep_images' => [$photo->media_asset_id]]))->assertRedirect();
        $this->post(route('listings.store'), $this->offer(['photos' => [UploadedFile::fake()->image('otra.png')]]))->assertSessionHasErrors('quota');
    }

    /** Los envíos retirados siguen contando; la frontera exacta de 24 horas vuelve a liberar el cupo. */
    public function test_el_cupo_de_envios_utiliza_una_ventana_movil_incluso_con_solicitudes_retiradas(): void
    {
        config(['tradevector.listings.max_reviews_24h' => 1]);
        $this->freezeSecond();
        $owner = $this->seller();
        $listing = $this->listing($owner);
        $this->actingAs($owner)->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'withdraw'])->assertRedirect();
        $photo = $listing->currentRevision->images()->sole();
        $input = $this->offer(['version' => $listing->fresh()->version, 'keep_images' => [$photo->media_asset_id]]);
        $this->put(route('listings.update', $listing), $input)->assertSessionHasErrors('quota');
        $this->travel(24)->hours();
        $this->put(route('listings.update', $listing), $input)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, ReviewRequest::count());
    }
}
