<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\Messaging\MessagingWorkflow;
use App\Services\Messaging\ReportWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\TestCase;

/** Reportes por objetivo, asignación sin conflicto y acceso mínimo con registro de evidencia. */
class MessagingReportsTest extends TestCase
{
    use InteractsWithListings, InteractsWithMessaging, RefreshDatabase;

    /** Referencias pequeñas y disco temporal, sin datos de usuarios reales. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** Texto ficticio de explicación; no copia el resto de la conversación. */
    private function details(): array
    {
        return ['reason_code' => 'spam', 'details' => 'Explicación ficticia del contenido denunciado.'];
    }

    /** Un reporte abierto repetido conserva su referencia y no consume una segunda plaza. */
    public function test_un_participante_reporta_un_mensaje_ajeno_sin_duplicar_casos_abiertos(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $message = $conversation->messages()->sole();
        $this->actingAs($owner)->post(route('reports.message-store', $message->public_id), $this->details())->assertRedirect(route('reports.mine'));
        $this->post(route('reports.message-store', $message->public_id), $this->details())->assertRedirect();
        $report = Report::sole();
        $this->assertSame($message->id, $report->message_id);
        $this->assertSame($buyer->id, $report->subject_user_id);
        $this->assertStringNotContainsString('Explicación ficticia', DB::table('reports')->value('details'));
    }

    /** Conocer un mensaje no basta para reportarlo; tampoco se denuncia un mensaje propio. */
    public function test_un_tercero_o_el_autor_no_puede_reportar_ese_mensaje(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $message = $conversation->messages()->sole();
        $this->actingAs(User::factory()->create())->get(route('reports.message-form', $message->public_id))->assertNotFound();
        $this->post(route('reports.message-store', $message->public_id), $this->details())->assertNotFound();
        $this->actingAs($buyer)->post(route('reports.message-store', $message->public_id), $this->details())->assertStatus(422);
    }

    /** La evidencia no aparece en la cola ni antes de tomar el caso y no incluye mensajes vecinos. */
    public function test_la_evidencia_se_limita_al_mensaje_reportado_y_al_revisor_asignado(): void
    {
        $owner = $this->seller();
        $owner->forceFill(['email' => 'denunciante-ficticio@example.invalid'])->save();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing, ['body' => 'MENSAJE-REPORTADO-FICTICIO']);
        $message = $conversation->messages()->sole();
        app(MessagingWorkflow::class)->send($buyer, $conversation, $this->messageInput(['body' => 'MENSAJE-VECINO-QUE-NO-SE-ENTREGA']));
        $report = app(ReportWorkflow::class)->message($owner, $message, $this->details());
        $moderator = $this->moderator();
        $this->get(route('report-reviews.index'))->assertOk()->assertDontSee('MENSAJE-REPORTADO-FICTICIO');
        $this->get(route('report-reviews.show', $report))->assertForbidden();
        $this->post(route('report-reviews.claim', $report))->assertRedirect(route('report-reviews.show', $report));
        $this->get(route('report-reviews.show', $report))->assertOk()->assertSee('MENSAJE-REPORTADO-FICTICIO')->assertDontSee('MENSAJE-VECINO-QUE-NO-SE-ENTREGA')->assertDontSee('denunciante-ficticio@example.invalid');
        $this->get(route('messages.show', $conversation))->assertNotFound();
        $this->assertDatabaseHas('audit_events', ['actor_id' => $moderator->id, 'action' => 'report.evidence_viewed', 'resource_id' => $report->id]);
        $this->assertStringNotContainsString('MENSAJE-REPORTADO', AuditEvent::where('action', 'report.evidence_viewed')->sole()->metadata ? json_encode(AuditEvent::where('action', 'report.evidence_viewed')->sole()->metadata) : '');
    }

    /** Otro moderador no puede leer o apropiarse de un caso asignado ni aprovechar su rol para abrir el chat. */
    public function test_la_asignacion_excluye_otro_revisor_y_se_revalida_al_resolver(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $conversation = $this->contact(User::factory()->create(), $listing);
        $report = app(ReportWorkflow::class)->message($owner, $conversation->messages()->sole(), $this->details());
        $first = $this->moderator();
        app(ReportWorkflow::class)->claim($first, $report);
        $this->moderator();
        $this->get(route('report-reviews.show', $report))->assertForbidden();
        $this->post(route('report-reviews.claim', $report))->assertForbidden();
        $this->post(route('report-reviews.decide', $report), ['action' => 'resolve', 'note' => 'Resolución que no debe aplicarse.'])->assertForbidden();
    }

    /** El denunciante y el denunciado tampoco pueden tomar el caso si reciben permisos internos. */
    public function test_no_se_admite_revisar_un_caso_propio(): void
    {
        $moderator = $this->moderator();
        SellerProfile::factory()->create(['user_id' => $moderator->id]);
        $listing = $this->published($moderator);
        $conversation = $this->contact(User::factory()->create(), $listing);
        $report = app(ReportWorkflow::class)->message($moderator, $conversation->messages()->sole(), $this->details());
        $this->actingAs($moderator)->withSession(['auth.staff_two_factor' => ['user_id' => $moderator->id, 'secret_fingerprint' => hash('sha256', $moderator->two_factor_secret)]])->post(route('report-reviews.claim', $report))->assertForbidden();
    }

    /** Cerrar el caso revoca el acceso operativo a su evidencia sin borrar el mensaje o el historial de decisiones. */
    public function test_resolver_con_motivo_cierra_el_acceso_a_evidencia(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $conversation = $this->contact(User::factory()->create(), $listing);
        $report = app(ReportWorkflow::class)->message($owner, $conversation->messages()->sole(), $this->details());
        $moderator = $this->moderator();
        app(ReportWorkflow::class)->claim($moderator, $report);
        app(ReportWorkflow::class)->decide($moderator, $report, ['action' => 'triage', 'priority' => 'normal', 'note' => 'Primera evaluación ficticia de prioridad.']);
        $this->post(route('report-reviews.decide', $report), ['action' => 'resolve', 'note' => 'Caso revisado con el contenido mínimo disponible.'])->assertRedirect(route('report-reviews.index'));
        $this->get(route('report-reviews.show', $report))->assertForbidden();
        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('report_actions', 3);
        $this->assertStringNotContainsString('Caso revisado', DB::table('report_actions')->where('action', 'resolve')->value('note'));
    }

    /** La medida es reversible desde el caso, impide envíos y no permite dejar una restricción propia sin caso abierto. */
    public function test_restringir_y_restaurar_contacto_no_borra_el_historial(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $report = app(ReportWorkflow::class)->message($owner, $conversation->messages()->sole(), $this->details());
        $moderator = $this->moderator();
        app(ReportWorkflow::class)->claim($moderator, $report);
        $this->post(route('report-reviews.decide', $report), ['action' => 'restrict', 'note' => 'Se limita temporalmente el contacto durante la revisión.'])->assertRedirect();
        $this->assertNotNull($conversation->fresh()->restricted_at);
        $this->actingAs($buyer)->post(route('messages.start', $listing), $this->messageInput())->assertSessionHasErrors('body');
        $this->actingAs($moderator)->post(route('report-reviews.decide', $report), ['action' => 'resolve', 'note' => 'Todavía no puede cerrarse una medida propia.'])->assertStatus(409);
        $this->post(route('report-reviews.decide', $report), ['action' => 'restore', 'note' => 'Se restaura el contacto tras revisar la medida temporal.'])->assertRedirect();
        $this->assertNull($conversation->fresh()->restricted_at);
        $this->assertDatabaseCount('messages', 1);
    }

    /** La versión pública denunciada no cambia cuando el vendedor envía una corrección. */
    public function test_el_reporte_de_anuncio_referencia_la_revision_que_estaba_publicada(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $revision = $listing->currentRevision;
        $reporter = User::factory()->create();
        $this->actingAs($reporter)->post(route('reports.listing-store', $listing), $this->details() + ['listing_revision_id' => $revision->id])->assertRedirect();
        $report = Report::sole();
        $this->assertSame($revision->id, $report->listing_revision_id);
        $this->actingAs($owner)->put(route('listings.update', $listing), $this->offer(['version' => $listing->version, 'title' => 'TITULO-NUEVO-NO-REPORTADO', 'keep_images' => $revision->images()->pluck('media_asset_id')->all()]))->assertRedirect();
        $moderator = $this->moderator();
        app(ReportWorkflow::class)->claim($moderator, $report);
        $this->get(route('report-reviews.show', $report))->assertOk()->assertSee($revision->title)->assertDontSee('TITULO-NUEVO-NO-REPORTADO');
        $asset = $revision->images()->with('asset')->first()->asset;
        $this->get(route('report-reviews.image', ['report' => $report, 'asset' => $asset->public_id]))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    /** El seguimiento del denunciante no expone reportes ajenos ni las notas cifradas del personal. */
    public function test_mis_reportes_es_privado_y_no_muestra_notas_internas(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $conversation = $this->contact(User::factory()->create(), $listing);
        $report = app(ReportWorkflow::class)->message($owner, $conversation->messages()->sole(), $this->details());
        $moderator = $this->moderator();
        app(ReportWorkflow::class)->claim($moderator, $report);
        app(ReportWorkflow::class)->decide($moderator, $report, ['action' => 'triage', 'priority' => 'normal', 'note' => 'Primera evaluación ficticia de prioridad.']);
        app(ReportWorkflow::class)->decide($moderator, $report, ['action' => 'dismiss', 'note' => 'NOTA-INTERNA-FICTICIA-NO-PUBLICA']);
        $this->actingAs($owner)->get(route('reports.mine'))->assertOk()->assertSee('Desestimado')->assertDontSee('NOTA-INTERNA-FICTICIA-NO-PUBLICA');
        $this->actingAs(User::factory()->create())->get(route('reports.mine'))->assertOk()->assertDontSee(substr($report->public_id, 0, 8));
    }

    /** La misma cuota protege denuncias sobre diferentes objetivos y reutilizar una abierta no cuenta otra vez. */
    public function test_los_reportes_tienen_cupo_y_no_aceptan_objetivos_privados_ajenos(): void
    {
        config(['tradevector.messaging.reports_24h' => 1]);
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $first = $conversation->messages()->sole();
        $second = app(MessagingWorkflow::class)->send($buyer, $conversation, $this->messageInput(['body' => 'Otra entrada ficticia denunciable.']));
        $this->actingAs($owner)->post(route('reports.message-store', $first->public_id), $this->details())->assertRedirect();
        $this->post(route('reports.message-store', $first->public_id), $this->details())->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('reports.message-store', $second->public_id), $this->details())->assertSessionHasErrors('body');
        $this->assertDatabaseCount('reports', 1);
    }
}
