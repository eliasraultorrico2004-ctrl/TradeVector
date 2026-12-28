<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ListingStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithListings;
use Tests\TestCase;

/** Decisiones sobre instantáneas: permisos, 2FA, conflictos y trazabilidad verificables en HTTP. */
class ListingModerationTest extends TestCase
{
    use InteractsWithListings, RefreshDatabase;

    /** Referencias y fotografías ficticias aisladas de la base local. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** El recorrido comercial termina con una oferta visible a un visitante distinto del vendedor. */
    public function test_aprobar_publica_exactamente_la_revision_inspeccionada_y_registra_el_motivo(): void
    {
        $listing = $this->listing($this->seller());
        $moderator = $this->moderator();
        $request = $listing->reviewRequests()->sole();
        $this->get(route('reviews.show', $request))->assertOk()->assertSee($listing->currentRevision->title);
        $this->post(route('reviews.decide', $request), $this->approval($listing))->assertRedirect(route('reviews.index'));
        $this->assertSame(ListingStatus::Published, $listing->fresh()->status);
        $this->assertDatabaseHas('moderation_actions', ['actor_id' => $moderator->id, 'listing_id' => $listing->id, 'from_status' => 'pending_review', 'to_status' => 'published']);
        auth()->logout();
        $this->get(route('catalog.show', $listing))->assertOk()->assertSee('Teléfono ficticio de prueba');
    }

    /** El rol interno no permite aprobar ni rechazar la oferta de la misma cuenta. */
    public function test_la_autorrevision_esta_prohibida(): void
    {
        $moderator = $this->moderator();
        SellerProfile::factory()->create(['user_id' => $moderator->id]);
        $listing = $this->listing($moderator);
        $request = $listing->reviewRequests()->sole();
        $this->post(route('reviews.decide', $request), $this->approval($listing))->assertForbidden();
        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);
    }

    /** No basta un checkbox genérico ni una sesión ordinaria para conceder publicación. */
    public function test_aprobar_requiere_todas_las_comprobaciones_humanas(): void
    {
        $listing = $this->listing($this->seller());
        $this->moderator();
        $this->post(route('reviews.decide', $listing->reviewRequests()->sole()), array_replace($this->approval($listing), ['checks' => ['price']]))->assertSessionHasErrors('checks');
        $this->assertDatabaseCount('moderation_actions', 0);
    }

    /** Los motivos del rechazo son obligatorios y quedan disponibles para la corrección del propietario. */
    public function test_rechazar_con_motivo_permita_corregir_sin_reescribir_la_revision_rechazada(): void
    {
        $owner = $this->seller();
        $listing = $this->listing($owner);
        $old = $listing->currentRevision;
        $this->moderator();
        $this->post(route('reviews.decide', $listing->reviewRequests()->sole()), ['version' => $listing->version, 'decision' => 'reject', 'reason_code' => 'incomplete', 'reason_text' => 'Describe los accesorios incluidos antes de volver a enviar.'])->assertRedirect();
        $this->actingAs($owner)->get(route('listings.index'))->assertOk()->assertSee('Describe los accesorios incluidos');
        $photo = $old->images()->sole();
        $this->put(route('listings.update', $listing), $this->offer(['intent' => 'save', 'version' => $listing->fresh()->version, 'title' => 'Teléfono con accesorios descritos', 'keep_images' => [$photo->media_asset_id]]))->assertRedirect();
        $this->assertSame(ListingStatus::Draft, $listing->fresh()->status);
        $this->assertSame('Teléfono ficticio de prueba', $old->fresh()->title);
        $this->assertDatabaseCount('moderation_actions', 1);
    }

    /** Una decisión repetida o tomada desde una pantalla vieja no puede duplicar el historial. */
    public function test_la_decision_obsoleta_no_se_repite(): void
    {
        $listing = $this->listing($this->seller());
        $this->moderator();
        $review = $listing->reviewRequests()->sole();
        $this->post(route('reviews.decide', $review), $this->approval($listing))->assertRedirect();
        $this->post(route('reviews.decide', $review), $this->approval($listing))->assertStatus(409);
        $this->assertDatabaseCount('moderation_actions', 1);
    }

    /** Retirar mientras un moderador inspecciona invalida su formulario, aunque conozca la solicitud. */
    public function test_una_solicitud_retirada_por_el_propietario_no_se_puede_aprobar(): void
    {
        $owner = $this->seller();
        $listing = $this->listing($owner);
        $review = $listing->reviewRequests()->sole();
        $this->actingAs($owner)->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'withdraw'])->assertRedirect();
        $this->moderator();
        $this->post(route('reviews.decide', $review), $this->approval($listing))->assertStatus(409);
    }

    /** Un moderador no puede explorar el nuevo borrador privado solo porque antes hubo otra solicitud. */
    public function test_una_solicitud_historica_no_concede_acceso_a_un_borrador_nuevo(): void
    {
        $owner = $this->seller();
        $listing = $this->listing($owner);
        $oldRequest = $listing->reviewRequests()->sole();
        $this->actingAs($owner)->post(route('listings.transition', $listing), ['version' => $listing->version, 'action' => 'withdraw']);
        $this->put(route('listings.update', $listing), $this->offer(['intent' => 'save', 'version' => $listing->fresh()->version, 'title' => 'Borrador privado aún no enviado']))->assertRedirect();
        $this->moderator();
        $this->get(route('reviews.measure', $listing))->assertNotFound();
        $this->get(route('reviews.show', $oldRequest))->assertOk()->assertDontSee('Borrador privado aún no enviado');
    }

    /** Suspender el vendedor durante la revisión impide publicar y oculta sus ofertas inmediatamente. */
    public function test_no_se_aprueba_una_oferta_de_una_cuenta_suspendida(): void
    {
        $owner = $this->seller();
        $listing = $this->listing($owner);
        $owner->forceFill(['status' => AccountStatus::Suspended])->save();
        $this->moderator();
        $this->post(route('reviews.decide', $listing->reviewRequests()->sole()), $this->approval($listing))->assertForbidden();
        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);
    }

    /** Cada medida se añade al historial y admitir una revisión no restituye publicación por sí solo. */
    public function test_retirar_y_admitir_revision_conserva_historial_y_consume_otra_solicitud(): void
    {
        $listing = $this->published($this->seller());
        $this->moderator();
        $data = ['version' => $listing->version, 'action' => 'remove', 'reason_code' => 'private_data', 'reason_text' => 'Se retira para comprobar información privada visible.'];
        $this->post(route('reviews.moderate', $listing), $data)->assertRedirect();
        $this->assertSame(ListingStatus::Removed, $listing->fresh()->status);
        $data = array_replace($data, ['version' => $listing->fresh()->version, 'action' => 'reopen', 'reason_text' => 'Se admite una nueva revisión tras comprobar la medida.']);
        $this->post(route('reviews.moderate', $listing), $data)->assertRedirect();
        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);
        $this->assertDatabaseCount('review_requests', 2);
        $this->assertDatabaseCount('moderation_actions', 3);
    }

    /** Las rutas de revisión exigen permiso explícito y prueba de 2FA vigente, no solo acceso a cuenta. */
    public function test_el_area_de_revision_rechaza_cuentas_ordinarias_o_sesiones_sin_segundo_factor(): void
    {
        $this->actingAs(User::factory()->create())->get(route('reviews.index'))->assertForbidden();
        $moderator = $this->moderator();
        $this->withSession(['auth.staff_two_factor' => []])->get(route('reviews.index'))->assertForbidden();
        $this->assertTrue($moderator->isStaff());
    }
}
