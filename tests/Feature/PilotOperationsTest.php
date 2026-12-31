<?php

namespace Tests\Feature;

use App\Models\OperationAction;
use App\Models\OperationalIncident;
use App\Models\ReportEvaluation;
use App\Models\User;
use App\Services\Messaging\ReportWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\Concerns\InteractsWithOperations;
use Tests\TestCase;

/** Admisión reversible, incidencias y primera evaluación humana, con roles y sesiones vigentes. */
class PilotOperationsTest extends TestCase
{
    use InteractsWithListings, InteractsWithMessaging, InteractsWithOperations, RefreshDatabase;

    /** Referencias y disco aislados para comprobar los flujos completos. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** Una pausa no cambia cupos, publicaciones existentes o historial, y admite reversión versionada. */
    public function test_pausar_admision_impide_solicitudes_y_contactos_nuevos_pero_no_chats_existentes(): void
    {
        $seller = $this->seller();
        $listing = $this->published($seller);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $this->administrator();
        $pause = ['version' => 1, 'submissions_paused' => 1, 'contacts_paused' => 1, 'note' => 'Pausa ficticia por capacidad de revisión.'];
        $this->post(route('operations.pause'), $pause)->assertRedirect();
        $this->actingAs(User::factory()->create())->post(route('messages.start', $listing), $this->messageInput())->assertSessionHasErrors('operation');
        $this->actingAs($buyer)->post(route('messages.start', $listing), $this->messageInput())->assertRedirect();
        $this->assertSame(2, $conversation->messages()->count());
        $this->actingAs($seller)->post(route('listings.store'), $this->offer(['intent' => 'save']))->assertRedirect();
        $this->post(route('listings.store'), $this->offer() + ['photos' => [UploadedFile::fake()->image('ficticia.png', 80, 60)]])->assertSessionHasErrors('operation');
        $this->assertSame(20, config('tradevector.listings.max_active'));
        $this->get(route('catalog.show', $listing))->assertOk();
        $this->administrator();
        $this->post(route('operations.pause'), $pause)->assertStatus(409);
        $this->post(route('operations.pause'), array_replace($pause, ['version' => 2, 'submissions_paused' => 0, 'contacts_paused' => 0]))->assertRedirect();
        $this->assertFalse((bool) DB::table('operational_states')->value('contacts_paused'));
        $this->assertSame(['submissions_paused' => true, 'contacts_paused' => true], OperationAction::where('action', 'admission_changed')->first()->context['to']);
    }

    /** La incidencia requiere contención antes de resolución, y las versiones impiden transiciones obsoletas. */
    public function test_incidencias_conservan_contencion_resolucion_y_reapertura(): void
    {
        $this->administrator();
        $input = ['client_key' => (string) Str::uuid(), 'title' => 'Incidencia ficticia de acceso', 'severity' => 'critical', 'note' => 'Explicación ficticia sin datos personales.'];
        $this->post(route('operations.open'), $input)->assertRedirect();
        $this->post(route('operations.open'), $input)->assertRedirect();
        $incident = OperationalIncident::sole();
        $this->assertStringNotContainsString('Incidencia ficticia', DB::table('operational_incidents')->value('title'));
        $this->get(route('operations.index'))->assertOk()->assertSee('crítica conocida sin contener');
        $change = ['version' => 1, 'action' => 'resolve', 'note' => 'Comprobación ficticia de la medida aplicada.'];
        $this->post(route('operations.change', $incident), $change)->assertStatus(409);
        $this->post(route('operations.change', $incident), array_replace($change, ['action' => 'contain']))->assertRedirect();
        $this->post(route('operations.change', $incident), $change)->assertStatus(409);
        $this->post(route('operations.change', $incident), array_replace($change, ['version' => 2]))->assertRedirect();
        $this->post(route('operations.change', $incident), array_replace($change, ['version' => 3, 'action' => 'reopen']))->assertRedirect();
        $this->assertSame('open', $incident->fresh()->status);
        $this->assertDatabaseCount('operation_actions', 4);
        $this->assertStringNotContainsString('Explicación ficticia', DB::table('operation_actions')->value('note'));
    }

    /** Moderación atiende reportes/soporte, pero no obtiene pausas, suspensión ni métricas por su rol. */
    public function test_permisos_de_operacion_estan_separados_y_exigen_factor(): void
    {
        $this->moderator();
        foreach (['operations.index', 'metrics.index', 'accounts.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('support-review.index'))->assertOk();
        $this->administrator();
        $this->withSession(['auth.staff_two_factor' => []])->get(route('operations.index'))->assertForbidden();
        $this->get(route('metrics.index'))->assertForbidden();
    }

    /** Tomar un caso no acredita primera evaluación; el cierre exige prioridad explícita, con fecha inmutable. */
    public function test_triaje_registra_primera_evaluacion_sin_copiar_evidencia_y_no_se_reescribe(): void
    {
        $seller = $this->seller();
        $listing = $this->published($seller);
        $chat = $this->contact(User::factory()->create(), $listing);
        $report = app(ReportWorkflow::class)->message($seller, $chat->messages()->sole(), ['reason_code' => 'spam', 'details' => 'Explicación ficticia del reporte de prueba.']);
        $moderator = $this->moderator();
        app(ReportWorkflow::class)->claim($moderator, $report);
        $this->assertDatabaseCount('report_evaluations', 0);
        $this->post(route('report-reviews.decide', $report), ['action' => 'resolve', 'note' => 'Todavía no se ha evaluado la prioridad.'])->assertStatus(409);
        $this->post(route('report-reviews.decide', $report), ['action' => 'triage', 'note' => 'Evaluación ficticia sin prioridad inválida.'])->assertSessionHasErrors('priority');
        $input = ['action' => 'triage', 'priority' => 'high', 'note' => 'Primera evaluación ficticia para priorizar la atención.'];
        $this->post(route('report-reviews.decide', $report), $input)->assertRedirect();
        $evaluation = ReportEvaluation::sole();
        $this->assertSame('high', $evaluation->priority);
        $this->assertSame($moderator->id, $evaluation->actor_id);
        $this->post(route('report-reviews.decide', $report), $input)->assertStatus(409);
        $this->assertEquals($evaluation->evaluated_at, $evaluation->fresh()->evaluated_at);
        $this->post(route('report-reviews.decide', $report), ['action' => 'resolve', 'note' => 'Actuación terminada tras evaluar el caso.'])->assertRedirect();
    }

    /** Las nuevas migraciones conservan el CHECK de objetivo de reportes y las referencias del historial de mensajes. */
    public function test_la_migracion_de_operacion_conserva_restricciones_previas(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Inspección específica del esquema SQLite; PostgreSQL usa ALTER nativo.');
        }
        $sql = DB::table('sqlite_master')->where('name', 'reports')->value('sql');
        $this->assertStringContainsString('CHECK', $sql);
        $this->assertStringContainsString('message_id IS NOT NULL', $sql);
        $this->assertStringContainsString('CHECK', DB::table('sqlite_master')->where('name', 'conversations')->value('sql'));
    }

    /** La cola permite priorizar gravedad conocida sin cargar textos ni detalles antes de la consulta autorizada. */
    public function test_la_cola_prioriza_criticos_y_casos_sin_evaluar_sin_exponer_evidencia(): void
    {
        $seller = $this->seller();
        $listing = $this->published($seller);
        $moderator = $this->moderator();
        $cases = [];
        foreach (['low', null, 'critical'] as $priority) {
            $report = app(ReportWorkflow::class)->listing(User::factory()->create(), $listing, ['listing_revision_id' => $listing->current_revision_id, 'reason_code' => 'spam', 'details' => 'DETALLE-FICTICIO-QUE-NO-APARECE-EN-COLA']);
            app(ReportWorkflow::class)->claim($moderator, $report);
            if ($priority) {
                ReportEvaluation::create(['report_id' => $report->id, 'actor_id' => $moderator->id, 'priority' => $priority, 'evaluated_at' => now('UTC')]);
            }
            $cases[] = substr($report->public_id, 0, 8);
        }
        $this->get(route('report-reviews.index'))->assertOk()->assertSeeInOrder([$cases[2], $cases[1], $cases[0]])->assertDontSee('DETALLE-FICTICIO-QUE-NO-APARECE-EN-COLA');
    }
}
