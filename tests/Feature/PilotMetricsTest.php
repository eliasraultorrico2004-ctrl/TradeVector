<?php

namespace Tests\Feature;

use App\Models\MetricSnapshot;
use App\Models\Report;
use App\Models\ReportEvaluation;
use App\Models\User;
use App\Services\Operations\AttentionCalendar;
use App\Services\Operations\PilotMetrics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\Concerns\InteractsWithOperations;
use Tests\TestCase;

/** Cohortes, vencimientos por sesiones y capturas sin identidades o mensajes privados. */
class PilotMetricsTest extends TestCase
{
    use InteractsWithListings, InteractsWithMessaging, InteractsWithOperations, RefreshDatabase;

    /** Calendario fijo confirmado, con referencias ficticias aisladas. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** Los eventos de jueves y miércoles respetan las dos sesiones y el cierre exacto inicia otra ventana. */
    public function test_el_calendario_usa_lunes_a_miercoles_19_a_21_y_no_horas_naturales(): void
    {
        $calendar = app(AttentionCalendar::class);
        foreach ([
            ['2026-12-31 10:00', '2027-01-05 21:00'],
            ['2026-12-30 20:00', '2027-01-04 21:00'],
            ['2026-12-30 21:00', '2027-01-05 21:00'],
            ['2027-01-04 19:00', '2027-01-05 21:00'],
        ] as [$received, $expected]) {
            $deadline = $calendar->deadline(CarbonImmutable::parse($received, 'America/La_Paz'));
            $this->assertSame($expected, $deadline->setTimezone('America/La_Paz')->format('Y-m-d H:i'));
            $this->assertSame('UTC', $deadline->timezoneName);
        }
    }

    /** Con cero casos no se inventa cumplimiento del 100 % ni apertura del piloto. */
    public function test_metricas_vacias_no_se_presentan_como_exito(): void
    {
        $this->administrator();
        $this->get(route('metrics.index'))->assertOk()->assertSee('Sin casos.')->assertSee('Evidencia insuficiente');
        $data = app(PilotMetrics::class)->calculate(['from' => now()->toDateString(), 'to' => now()->toDateString()]);
        $this->assertNull($data['seller_response']['percent']);
        $this->assertSame(0, $data['conversations']);
        $this->assertNull($data['reports']['percent']);
    }

    /** Se separan tardías, puntuales y jóvenes, y se excluyen pruebas sin leer cuerpos. */
    public function test_respuesta_de_vendedor_solo_usa_cohortes_maduras_y_excluye_pruebas(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-06 20:00', 'America/La_Paz'));
        $listing = $this->published($this->seller());
        foreach ([['2027-01-04 19:00', '2027-01-05 19:00'], ['2027-01-03 18:00', '2027-01-06 19:00'], ['2027-01-06 19:00', null]] as [$start, $reply]) {
            $conversation = $this->contact(User::factory()->create(), $listing);
            $conversation->update(['started_at' => CarbonImmutable::parse($start, 'America/La_Paz'), 'first_seller_reply_at' => $reply ? CarbonImmutable::parse($reply, 'America/La_Paz') : null]);
        }
        $excluded = User::factory()->create();
        $excluded->forceFill(['excluded_from_pilot' => true])->save();
        $this->contact($excluded, $listing);
        $data = app(PilotMetrics::class)->calculate(['from' => '2027-01-01', 'to' => '2027-01-06']);
        $this->assertSame(3, $data['conversations']);
        $this->assertSame(3, $data['buyers']);
        $this->assertSame(2, $data['seller_response']['mature']);
        $this->assertSame(1, $data['seller_response']['met']);
        $this->assertSame(1, $data['seller_response']['immature']);
        $this->assertSame(50.0, $data['seller_response']['percent']);
        $this->assertSame(1, $data['current_inventory']['listings']);
        $this->assertStringNotContainsString('Consulta ficticia', json_encode($data));
    }

    /** Se excluyen retiradas y una asignación de reporte no sustituye evaluación; se conserva la espera natural. */
    public function test_plazos_administrativos_cuentan_vencidos_y_muestran_pendientes_no_maduros(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-06 20:00', 'America/La_Paz'));
        $seller = $this->seller();
        $first = $this->listing($seller);
        $request = $first->reviewRequests()->sole();
        $request->update(['submitted_at' => CarbonImmutable::parse('2026-12-31 10:00', 'America/La_Paz'), 'status' => 'approved', 'first_decision_at' => CarbonImmutable::parse('2027-01-05 20:00', 'America/La_Paz')]);
        $second = $this->listing($seller);
        $second->reviewRequests()->sole()->update(['submitted_at' => CarbonImmutable::parse('2026-12-31 10:00', 'America/La_Paz')]);
        $third = $this->listing($seller);
        $third->reviewRequests()->sole()->update(['status' => 'withdrawn', 'submitted_at' => CarbonImmutable::parse('2027-01-06 19:00', 'America/La_Paz')]);
        $reporter = User::factory()->create();
        $report = Report::create(['public_id' => (string) Str::uuid(), 'reporter_id' => $reporter->id, 'subject_user_id' => $seller->id, 'target_type' => 'listing', 'listing_id' => $first->id, 'listing_revision_id' => $first->current_revision_id, 'reason_code' => 'spam', 'details' => 'Explicación ficticia sin datos personales.', 'status' => 'assigned', 'created_at' => CarbonImmutable::parse('2026-12-31 10:00', 'America/La_Paz')]);
        $data = app(PilotMetrics::class)->calculate(['from' => '2026-12-31', 'to' => '2027-01-06']);
        $this->assertSame(2, $data['reviews']['mature']);
        $this->assertSame(1, $data['reviews']['met']);
        $this->assertSame(1, $data['reviews']['excluded']);
        $this->assertSame(1, $data['reports']['mature']);
        $this->assertSame(0, $data['reports']['met']);
        $this->assertGreaterThan(100, $data['reports']['oldest_pending_hours']);
        ReportEvaluation::create(['report_id' => $report->id, 'actor_id' => $reporter->id, 'priority' => 'normal', 'evaluated_at' => CarbonImmutable::parse('2027-01-05 20:00', 'America/La_Paz')]);
        $this->assertSame(1, app(PilotMetrics::class)->calculate(['from' => '2026-12-31', 'to' => '2027-01-06'])['reports']['met']);
    }

    /** Capturar recalcula en servidor y no permite inventar cifras; la captura no cambia al recalcular después. */
    public function test_capturas_conservan_agregados_y_no_aceptan_cifras_del_navegador(): void
    {
        $this->administrator();
        $input = ['from' => now()->toDateString(), 'to' => now()->toDateString(), 'data' => ['conversations' => 999999]];
        $this->post(route('metrics.store'), $input)->assertRedirect();
        $snapshot = MetricSnapshot::sole();
        $this->assertSame(0, $snapshot->data['conversations']);
        $this->get(route('metrics.snapshot', $snapshot))->assertOk()->assertSee('Informe guardado.');
        $this->assertStringNotContainsString('@', json_encode($snapshot->data));
        $this->assertSame('19:00', $snapshot->data['calendar']['start']);
    }

    /** Las fechas inválidas o futuras no se convierten en indicadores silenciosamente distintos. */
    public function test_el_intervalo_se_valida_antes_de_consultar(): void
    {
        $this->administrator();
        $this->get(route('metrics.index', ['from' => 'no-es-fecha', 'to' => now()->toDateString()]))->assertSessionHasErrors('from');
        $this->get(route('metrics.index', ['from' => now()->toDateString(), 'to' => now()->addDay()->toDateString()]))->assertSessionHasErrors('to');
    }
}
