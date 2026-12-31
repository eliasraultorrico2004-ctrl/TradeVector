<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\SupportEntry;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithOperations;
use Tests\TestCase;

/** Soporte público por credencial independiente, asignación interna y separación de notas privadas. */
class SupportTest extends TestCase
{
    use InteractsWithListings, InteractsWithOperations, RefreshDatabase;

    /** Abre mediante HTTP real y obtiene únicamente el código ficticio de la respuesta de prueba. */
    private function openTicket(): array
    {
        $this->get(route('support.index'))->assertOk();
        $drafts = session('support.drafts');
        $key = array_key_last($drafts);
        $this->post(route('support.store'), $this->supportInput() + ['client_key' => $key])->assertRedirect();

        return [SupportTicket::latest('id')->firstOrFail(), $drafts[$key], $key];
    }

    /** Crear no necesita sesión de cuenta; la referencia sola no entrega texto y el código no queda en base. */
    public function test_crear_consulta_otorga_seguimiento_sin_copiar_codigo_o_texto_a_base_plana(): void
    {
        [$ticket, $secret, $key] = $this->openTicket();
        $this->get(route('support.show', $ticket))->assertOk()->assertSee('Descripción ficticia');
        $raw = DB::table('support_tickets')->sole();
        $this->assertNotSame($ticket->body, $raw->body);
        $this->assertNotSame($ticket->subject, $raw->subject);
        $this->assertSame(hash('sha256', $secret), $raw->access_hash);
        $this->assertStringNotContainsString($secret, json_encode($raw));
        $this->post(route('support.store'), $this->supportInput() + ['client_key' => $key])->assertRedirect();
        $this->assertDatabaseCount('support_tickets', 1);
    }

    /** El usuario conserva la sesión o usa referencia y código por POST; el código no se refleja como old input. */
    public function test_referencia_sin_codigo_no_permite_consultar_y_recuperar_exige_ambos(): void
    {
        [$ticket, $secret] = $this->openTicket();
        session()->forget(['support.grants', 'support_access_code']);
        $this->get(route('support.show', $ticket))->assertNotFound();
        $this->post(route('support.access'), ['reference' => $ticket->public_id, 'access_code' => str_repeat('x', 48)])->assertSessionHasErrors('reference');
        $this->assertNull(session()->getOldInput('access_code'));
        $this->post(route('support.access'), ['reference' => $ticket->public_id, 'access_code' => $secret])->assertRedirect(route('support.show', $ticket));
        $this->get(route('support.show', $ticket))->assertOk();
    }

    /** Soporte sigue siendo público para una cuenta suspendida, sin conceder acceso a mensajes u operaciones privadas. */
    public function test_la_cuenta_suspendida_puede_pedir_soporte_pero_no_usar_la_cuenta(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['status' => AccountStatus::Suspended])->save();
        $this->actingAs($user)->get(route('support.index'))->assertOk()->assertSee('19:00');
        $this->get(route('messages.index'))->assertForbidden();
        $this->assertGuest();
    }

    /** El asunto y cuerpo no aparecen en la cola antes de la toma explícita, ni otro agente puede abrir el caso. */
    public function test_asignacion_y_permiso_limitan_contenido_del_expediente(): void
    {
        [$ticket] = $this->openTicket();
        $agent = $this->moderator();
        $this->get(route('support-review.index'))->assertOk()->assertDontSee($ticket->subject)->assertDontSee($ticket->body);
        $this->get(route('support-review.show', $ticket))->assertForbidden();
        $this->post(route('support-review.claim', $ticket))->assertRedirect();
        $this->get(route('support-review.show', $ticket))->assertOk()->assertSee($ticket->body);
        $this->moderator();
        $this->get(route('support-review.show', $ticket))->assertForbidden();
        $this->post(route('support-review.claim', $ticket))->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['actor_id' => $agent->id, 'action' => 'support.viewed']);
    }

    /** Respuestas públicas y notas son cifradas; la credencial pública nunca entrega notas internas. */
    public function test_notas_internas_no_se_entregan_al_portador_y_respuestas_si(): void
    {
        [$ticket] = $this->openTicket();
        $this->moderator();
        $this->post(route('support-review.claim', $ticket))->assertRedirect();
        $this->post(route('support-review.decide', $ticket), ['action' => 'note', 'version' => $ticket->fresh()->version, 'client_key' => (string) Str::uuid(), 'body' => 'NOTA-INTERNA-FICTICIA-RESERVADA'])->assertRedirect();
        $this->post(route('support-review.decide', $ticket), ['action' => 'reply', 'version' => $ticket->fresh()->version, 'client_key' => (string) Str::uuid(), 'body' => 'RESPUESTA-PUBLICA-FICTICIA-DEL-EQUIPO'])->assertRedirect();
        $this->get(route('support.show', $ticket))->assertOk()->assertSee('RESPUESTA-PUBLICA-FICTICIA-DEL-EQUIPO')->assertDontSee('NOTA-INTERNA-FICTICIA-RESERVADA');
        $this->assertStringNotContainsString('NOTA-INTERNA', DB::table('support_entries')->where('visibility', 'internal')->value('body'));
    }

    /** No se aceptan versiones antiguas o reutilización de intención con otro cuerpo; el reintento exacto no duplica. */
    public function test_responder_conserva_version_y_reintentos_sin_duplicados(): void
    {
        [$ticket] = $this->openTicket();
        $input = ['body' => 'Ampliación ficticia del problema para soporte.', 'version' => 1, 'client_key' => (string) Str::uuid(), 'visibility' => 'internal', 'actor_id' => 999];
        $this->post(route('support.reply', $ticket), $input)->assertRedirect();
        $this->post(route('support.reply', $ticket), $input)->assertRedirect();
        $this->assertDatabaseCount('support_entries', 1);
        $this->assertSame('public', SupportEntry::sole()->visibility);
        $this->assertNull(SupportEntry::sole()->actor_id);
        $this->post(route('support.reply', $ticket), array_replace($input, ['body' => 'Contenido diferente con la misma intención.']))->assertStatus(409);
        $this->post(route('support.reply', $ticket), array_replace($input, ['client_key' => (string) Str::uuid()]))->assertStatus(409);
    }

    /** El cierre conserva consulta y respuestas y exige reapertura explícita por el agente. */
    public function test_cerrar_y_reabrir_conservan_el_historial(): void
    {
        [$ticket] = $this->openTicket();
        $this->moderator();
        $this->post(route('support-review.claim', $ticket))->assertRedirect();
        $this->post(route('support-review.decide', $ticket), ['action' => 'resolve', 'version' => $ticket->fresh()->version, 'client_key' => (string) Str::uuid(), 'body' => 'Consulta ficticia resuelta y respuesta comunicada.'])->assertRedirect();
        $this->post(route('support.reply', $ticket), ['version' => $ticket->fresh()->version, 'client_key' => (string) Str::uuid(), 'body' => 'No debe añadirse al expediente cerrado.'])->assertStatus(409);
        $this->post(route('support-review.decide', $ticket), ['action' => 'reopen', 'version' => $ticket->fresh()->version, 'client_key' => (string) Str::uuid(), 'body' => 'Consulta reabierta para atender información adicional.'])->assertRedirect();
        $this->assertSame('assigned', $ticket->fresh()->status);
        $this->assertDatabaseCount('support_entries', 2);
    }

    /** La validación impide archivos, tamaños indebidos y metadatos inventados de cuenta. */
    public function test_limites_texto_y_contenido_html_se_representan_con_seguridad(): void
    {
        $this->get(route('support.index'));
        $key = array_key_last(session('support.drafts'));
        $this->post(route('support.store'), $this->supportInput(['body' => ' ']) + ['client_key' => $key])->assertSessionHasErrors('body');
        $this->post(route('support.store'), $this->supportInput(['body' => str_repeat('á', 2001)]) + ['client_key' => $key])->assertSessionHasErrors('body');
        $this->post(route('support.store'), $this->supportInput(['body' => '<script>alert("ficticio")</script> Descripción ficticia.']) + ['client_key' => $key, 'assigned_to' => 999, 'status' => 'resolved'])->assertRedirect();
        $ticket = SupportTicket::sole();
        $this->get(route('support.show', $ticket))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert', false);
        $this->assertNull($ticket->assigned_to);
        $this->assertSame('new', $ticket->status);
    }

    /** Las barreras HTTP están activas para intentos de recuperación y nuevas consultas. */
    public function test_limite_de_intentos_de_codigo_no_revela_contenido(): void
    {
        for ($index = 0; $index < 10; $index++) {
            $this->post(route('support.access'), ['reference' => (string) Str::uuid(), 'access_code' => str_repeat('z', 48)])->assertSessionHasErrors('reference');
        }
        $this->post(route('support.access'), ['reference' => (string) Str::uuid(), 'access_code' => str_repeat('z', 48)])->assertStatus(429);
    }
}
