<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Services\Listings\ImageProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithListings;
use Tests\TestCase;

/** Comprueba contenido binario y revocación real de entrega, sin usar archivos o fotografías personales. */
class ListingImageTest extends TestCase
{
    use InteractsWithListings, RefreshDatabase;

    /** Prepara disco temporal y las referencias mínimas de las ofertas ficticias. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** El derivado es una nueva imagen WebP, limitada en dimensiones y libre del metadato insertado como fixture. */
    public function test_se_recodifican_imagenes_y_se_eliminan_metadatos_del_derivado(): void
    {
        $file = UploadedFile::fake()->image('producto.png', 1800, 1000);
        $bytes = file_get_contents($file->getRealPath());
        $metadata = 'Descripción'."\0".'GPS-FICTICIO-QUE-NO-DEBE-PUBLICARSE';
        $chunk = pack('N', strlen($metadata)).'tEXt'.$metadata.pack('N', crc32('tEXt'.$metadata));
        file_put_contents($file->getRealPath(), substr($bytes, 0, 33).$chunk.substr($bytes, 33));
        $result = app(ImageProcessor::class)->prepare([$file])[0];
        $safe = Storage::disk('listing_media')->get($result['derived_path']);
        $this->assertSame('image/webp', getimagesizefromstring($safe)['mime']);
        $this->assertSame(1600, $result['width']);
        $this->assertStringNotContainsString('GPS-FICTICIO', $safe);
        $this->assertStringContainsString('GPS-FICTICIO', Storage::disk('listing_media')->get($result['original_path']));
    }

    /** La extensión no convierte HTML o SVG en una fotografía admitida. */
    public function test_no_se_acepta_svg_ni_contenido_que_solo_simula_una_imagen(): void
    {
        foreach ([['foto.png', '<html>Contenido ficticio</html>'], ['foto.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>']] as [$name, $content]) {
            $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['photos' => [UploadedFile::fake()->createWithContent($name, $content)]]))->assertSessionHasErrors('photos');
        }
        $this->assertDatabaseCount('media_assets', 0);
        $this->assertSame([], Storage::disk('listing_media')->allFiles());
    }

    /** Se comprueban bytes y píxeles antes de decodificar grandes reservas de memoria. */
    public function test_se_rechazan_archivos_excesivos_y_dimensiones_de_mas_de_veinte_megapixeles(): void
    {
        $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['photos' => [UploadedFile::fake()->create('grande.png', 5121, 'image/png')]]))->assertSessionHasErrors('photos');
        $file = UploadedFile::fake()->image('dimensiones.png', 10, 10);
        $bytes = file_get_contents($file->getRealPath());
        $header = pack('N', 5000).pack('N', 5000).substr($bytes, 24, 5);
        file_put_contents($file->getRealPath(), substr($bytes, 0, 16).$header.pack('N', crc32('IHDR'.$header)).substr($bytes, 33));
        $this->post(route('listings.store'), $this->offer(['photos' => [$file]]))->assertSessionHasErrors('photos');
        $this->assertDatabaseCount('listings', 0);
    }

    /** El chunk APNG acTL se rechaza aunque un decodificador acepte mostrar solo su primera imagen. */
    public function test_no_se_admiten_fotografias_png_animadas(): void
    {
        $file = UploadedFile::fake()->image('animada.png', 10, 10);
        $bytes = file_get_contents($file->getRealPath());
        $animation = pack('N', 2).pack('N', 0);
        $chunk = pack('N', 8).'acTL'.$animation.pack('N', crc32('acTL'.$animation));
        file_put_contents($file->getRealPath(), substr($bytes, 0, 33).$chunk.substr($bytes, 33));
        $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['photos' => [$file]]))->assertSessionHasErrors('photos');
        $this->assertSame([], Storage::disk('listing_media')->allFiles());
    }

    /** La inspección estructural detecta ANIM sin buscar coincidencias fortuitas en los píxeles. */
    public function test_no_se_admiten_chunks_de_animacion_webp(): void
    {
        $image = imagecreatetruecolor(10, 10);
        ob_start();
        imagewebp($image);
        $bytes = ob_get_clean();
        imagedestroy($image);
        $payload = substr($bytes, 8).'ANIM'.pack('V', 6).str_repeat("\0", 6);
        $file = UploadedFile::fake()->createWithContent('animada.webp', 'RIFF'.pack('V', strlen($payload)).$payload);
        $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['photos' => [$file]]))->assertSessionHasErrors('photos');
    }

    /** El noveno archivo no deja ocho objetos previos vinculados ni objetos huérfanos. */
    public function test_no_se_pueden_enviar_mas_de_ocho_fotografias(): void
    {
        $files = [];
        for ($index = 0; $index < 9; $index++) {
            $files[] = UploadedFile::fake()->image('foto-'.$index.'.png');
        }
        $this->actingAs($this->seller())->post(route('listings.store'), $this->offer(['photos' => $files]))->assertSessionHasErrors('photos');
        $this->assertSame([], Storage::disk('listing_media')->allFiles());
    }

    /** Un visitante recibe el derivado y pierde la misma URL al pausar; el propietario mantiene acceso privado. */
    public function test_la_url_de_imagen_deja_de_entregar_contenido_tras_pausar(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $asset = $listing->currentRevision->images()->with('asset')->sole()->asset;
        $url = route('listing-images.show', ['listing' => $listing, 'asset' => $asset->public_id]);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($owner)->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'pause'])->assertRedirect();
        $this->get($url)->assertOk();
        auth()->logout();
        $this->get($url)->assertNotFound();
    }

    /** Ni una URL antigua ni otro anuncio permiten obtener una foto privada o la de otra cuenta. */
    public function test_no_se_entregan_fotos_ajenas_ni_de_cuentas_suspendidas(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $other = $this->listing($this->seller());
        $asset = $listing->currentRevision->images()->with('asset')->sole()->asset;
        auth()->logout();
        $this->get(route('listing-images.show', ['listing' => $other, 'asset' => $asset->public_id]))->assertNotFound();
        $owner->forceFill(['status' => AccountStatus::Suspended])->save();
        $this->get(route('listing-images.show', ['listing' => $listing, 'asset' => $asset->public_id]))->assertNotFound();
    }

    /** Los revisores necesitan el desafío vigente también al consultar fotografías privadas por URL directa. */
    public function test_las_fotografias_de_revision_exigen_segundo_factor_para_personal_interno(): void
    {
        $listing = $this->listing($this->seller());
        $asset = $listing->currentRevision->images()->with('asset')->sole()->asset;
        $url = route('listing-images.show', ['listing' => $listing, 'asset' => $asset->public_id]);
        $this->moderator();
        $this->get($url)->assertOk();
        $this->withSession(['auth.staff_two_factor' => []])->get($url)->assertNotFound();
    }
}
