<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ListingStatus;
use App\Models\AccountAction;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\Messaging\ReportWorkflow;
use App\Services\Operations\AccountWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\Concerns\InteractsWithOperations;
use Tests\TestCase;

/** RP-12, separación de permisos y medidas transaccionales sobre cuentas y sus publicaciones. */
class AccountOperationsTest extends TestCase
{
    use InteractsWithListings, InteractsWithMessaging, InteractsWithOperations, RefreshDatabase;

    /** Catálogo pequeño y archivos ficticios aislados. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** La medida coordina cuenta, solicitudes, anuncios y sesiones sin modificar historial privado. */
    public function test_suspender_retira_anuncios_activos_cancela_solicitudes_y_revoca_sesiones(): void
    {
        $seller = $this->seller();
        $published = $this->published($seller);
        $pending = $this->listing($seller);
        $paused = $this->published($seller);
        $paused->update(['status' => ListingStatus::Paused]);
        $draft = $this->listing($seller, ['intent' => 'save']);
        $sold = $this->published($seller);
        $sold->update(['status' => ListingStatus::Sold]);
        $conversation = $this->contact(User::factory()->create(), $published);
        config(['session.driver' => 'database']);
        $admin = $this->administrator();
        DB::table('sessions')->insert(['id' => 'sesion-ficticia-afectada', 'user_id' => $seller->id, 'payload' => '', 'last_activity' => time()]);
        $this->post(route('accounts.apply', $seller), $this->accountInput($seller))->assertRedirect();
        $this->assertSame(AccountStatus::Suspended, $seller->fresh()->status);
        foreach ([$published, $pending, $paused] as $listing) {
            $this->assertSame(ListingStatus::Removed, $listing->fresh()->status);
            $this->assertDatabaseHas('moderation_actions', ['listing_id' => $listing->id, 'actor_id' => $admin->id, 'reason_code' => 'account_suspension']);
        }
        $this->assertSame('cancelled', $pending->reviewRequests()->sole()->status);
        $this->assertSame(ListingStatus::Draft, $draft->fresh()->status);
        $this->assertSame(ListingStatus::Sold, $sold->fresh()->status);
        $this->assertSame(1, $conversation->messages()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-ficticia-afectada']);
        $this->get(route('catalog.show', $published))->assertNotFound();
        $this->assertStringNotContainsString('Motivo ficticio', DB::table('account_actions')->value('note'));
    }

    /** Rehabilitar conserva retiradas; solo otra revisión puede publicar de nuevo. */
    public function test_rehabilitar_no_republica_y_repetir_clave_no_duplica_actuaciones(): void
    {
        $seller = $this->seller();
        $listing = $this->published($seller);
        $admin = $this->administrator();
        $input = $this->accountInput($seller);
        $this->post(route('accounts.apply', $seller), $input)->assertRedirect();
        $this->post(route('accounts.apply', $seller), $input)->assertRedirect();
        $this->assertDatabaseCount('account_actions', 1);
        $this->post(route('accounts.apply', $seller), array_replace($input, ['note' => 'Texto distinto con la misma intención ficticia.']))->assertStatus(409);
        $this->post(route('accounts.apply', $seller), $this->accountInput($seller, 'restore'))->assertRedirect();
        $this->assertTrue($seller->fresh()->isActive());
        $this->assertSame(ListingStatus::Removed, $listing->fresh()->status);
        $this->assertDatabaseHas('audit_events', ['actor_id' => $admin->id, 'action' => 'account.restore']);
    }

    /** Un fallo al registrar la decisión revierte también cuenta, retiradas y cancelaciones. */
    public function test_un_fallo_de_actuacion_revierte_toda_la_suspension(): void
    {
        $seller = $this->seller();
        $listing = $this->published($seller);
        $admin = $this->administrator();
        AccountAction::creating(fn () => throw new \RuntimeException('Fallo ficticio de persistencia.'));
        try {
            app(AccountWorkflow::class)->apply($admin, $seller, $this->accountInput($seller));
            $this->fail('La prueba debía producir un fallo ficticio.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Fallo ficticio de persistencia.', $exception->getMessage());
        } finally {
            AccountAction::flushEventListeners();
            AccountAction::clearBootedModels();
        }
        $this->assertTrue($seller->fresh()->isActive());
        $this->assertSame(ListingStatus::Published, $listing->fresh()->status);
        $this->assertSame(0, AuditEvent::where('action', 'account.suspend')->count());
    }

    /** Moderación ordinaria no suspende, y ni administración puede actuar sobre sí misma o personal interno. */
    public function test_permiso_factor_y_destino_se_comprueban_en_cada_medida(): void
    {
        $target = User::factory()->create();
        $moderator = $this->moderator();
        $this->get(route('accounts.index'))->assertForbidden();
        $this->post(route('accounts.apply', $target), $this->accountInput($target))->assertForbidden();
        $admin = $this->administrator();
        $this->post(route('accounts.apply', $admin), $this->accountInput($admin))->assertForbidden();
        $this->post(route('accounts.apply', $moderator), $this->accountInput($moderator))->assertForbidden();
        $this->withSession(['auth.staff_two_factor' => []])->post(route('accounts.apply', $target), $this->accountInput($target))->assertForbidden();
        $this->assertDatabaseCount('account_actions', 0);
    }

    /** Versiones obsoletas y cuentas con cierre solicitado no se convierten silenciosamente en activas. */
    public function test_una_version_antigua_o_transicion_invalida_no_modifica_la_cuenta(): void
    {
        $target = User::factory()->create();
        $this->administrator();
        $input = $this->accountInput($target);
        $this->post(route('accounts.apply', $target), array_replace($input, ['version' => 99]))->assertStatus(409);
        $target->forceFill(['status' => AccountStatus::ClosureRequested])->save();
        $this->post(route('accounts.apply', $target), $this->accountInput($target, 'restore'))->assertStatus(409);
        $this->assertDatabaseCount('account_actions', 0);
    }

    /** La clasificación de pruebas también requiere autorización, motivo y una actuación separada. */
    public function test_excluir_e_incluir_en_metricas_no_cambia_estado_operativo(): void
    {
        $target = User::factory()->create();
        $this->administrator();
        $this->post(route('accounts.apply', $target), $this->accountInput($target, 'exclude'))->assertRedirect();
        $this->assertTrue($target->fresh()->excluded_from_pilot);
        $this->assertTrue($target->fresh()->isActive());
        $this->post(route('accounts.apply', $target), $this->accountInput($target, 'include'))->assertRedirect();
        $this->assertFalse($target->fresh()->excluded_from_pilot);
    }

    /** Las vistas internas no vuelcan emails y las búsquedas exactas usan POST. */
    public function test_el_listado_no_expone_correo_y_la_busqueda_lleva_al_estado(): void
    {
        $target = User::factory()->create(['email' => 'destino-ficticio@example.invalid']);
        $this->administrator();
        $this->get(route('accounts.index'))->assertOk()->assertDontSee($target->email);
        $this->post(route('accounts.lookup'), ['email' => $target->email])->assertRedirect(route('accounts.show', $target));
        $this->get(route('accounts.show', $target))->assertOk()->assertDontSee($target->email);
    }

    /** La medida desde caso deriva al denunciado y mantiene oculto al denunciante, sin abrir el chat. */
    public function test_suspender_desde_reporte_exige_asignacion_y_sujeto_correctos(): void
    {
        $seller = $this->seller();
        $listing = $this->published($seller);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $report = app(ReportWorkflow::class)->message($seller, $conversation->messages()->sole(), ['reason_code' => 'spam', 'details' => 'Explicación ficticia para el expediente de prueba.']);
        $admin = $this->administrator();
        $this->post(route('accounts.suspend-report', $report), $this->accountInput($buyer))->assertForbidden();
        app(ReportWorkflow::class)->claim($admin, $report);
        $this->post(route('accounts.suspend-report', $report), $this->accountInput($buyer))->assertRedirect();
        $this->assertFalse($buyer->fresh()->isActive());
        $this->assertTrue($seller->fresh()->isActive());
        $this->get(route('messages.show', $conversation))->assertNotFound();
    }
}
