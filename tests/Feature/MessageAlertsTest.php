<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Jobs\SendMessageAlert;
use App\Models\MessageAlert;
use App\Models\User;
use App\Notifications\NewPrivateMessage;
use App\Services\Messaging\ConversationAccess;
use App\Services\Messaging\MessageAlertDispatcher;
use App\Services\Messaging\MessagingWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\TestCase;

/** Los avisos revalidan privacidad y se reintentan sin modificar mensajes ya confirmados. */
class MessageAlertsTest extends TestCase
{
    use InteractsWithListings, InteractsWithMessaging, RefreshDatabase;

    /** Correo siempre simulado, disco temporal y envío de avisos habilitado solo dentro del escenario. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
        Notification::fake();
    }

    /** Repetir el job confirmado no envía otro aviso y nunca transporta texto privado. */
    public function test_un_aviso_exitoso_es_repetible_y_solo_contiene_acceso_a_la_bandeja(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $conversation = $this->contact(User::factory()->create(), $listing, ['body' => 'CUERPO-FICTICIO-QUE-NO-SALE-EN-CORREO']);
        config(['tradevector.messaging.email_notices' => true]);
        $alert = MessageAlert::sole();
        $job = new SendMessageAlert($alert->id);
        $job->handle(app(ConversationAccess::class));
        $job->handle(app(ConversationAccess::class));
        Notification::assertSentToTimes($owner, NewPrivateMessage::class, 1);
        $this->assertNotNull($alert->fresh()->sent_at);
        $mail = (new NewPrivateMessage)->toMail($owner);
        $this->assertStringNotContainsString('CUERPO-FICTICIO', json_encode($mail->toArray()));
        $this->assertStringNotContainsString($conversation->listing_title_snapshot, json_encode($mail->toArray()));
        $this->assertSame(route('messages.index'), $mail->actionUrl);
        $this->assertStringNotContainsString('CUERPO-FICTICIO', serialize($job));
    }

    /** Un bloqueo posterior al mensaje también suprime el aviso todavía pendiente. */
    public function test_un_bloqueo_suprime_avisos_pendientes(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        app(MessagingWorkflow::class)->block($owner, $conversation, true);
        config(['tradevector.messaging.email_notices' => true]);
        $alert = MessageAlert::sole();
        (new SendMessageAlert($alert->id))->handle(app(ConversationAccess::class));
        Notification::assertNothingSent();
        $this->assertNotNull($alert->fresh()->suppressed_at);
        $this->assertDatabaseCount('messages', 1);
    }

    /** Una cuenta que dejó de ser operativa no recibe correo por un chat anterior. */
    public function test_una_suspension_suprime_avisos_pendientes(): void
    {
        $owner = $this->seller();
        $this->contact(User::factory()->create(), $this->published($owner));
        $owner->forceFill(['status' => AccountStatus::Suspended])->save();
        config(['tradevector.messaging.email_notices' => true]);
        $alert = MessageAlert::sole();
        (new SendMessageAlert($alert->id))->handle(app(ConversationAccess::class));
        Notification::assertNothingSent();
        $this->assertNotNull($alert->fresh()->suppressed_at);
    }

    /** No se avisa de algo que el destinatario ya consultó o que quedó fuera de la ventana útil. */
    public function test_la_lectura_o_la_antiguedad_evitan_avisos_tardios(): void
    {
        $owner = $this->seller();
        $conversation = $this->contact(User::factory()->create(), $this->published($owner));
        app(MessagingWorkflow::class)->markRead($owner, $conversation, $conversation->last_message_id);
        config(['tradevector.messaging.email_notices' => true]);
        $first = MessageAlert::sole();
        (new SendMessageAlert($first->id))->handle(app(ConversationAccess::class));
        config(['tradevector.messaging.email_notices' => false]);
        $other = $this->contact(User::factory()->create(), $this->published($owner));
        $old = MessageAlert::where('conversation_id', $other->id)->sole();
        $old->update(['created_at' => CarbonImmutable::now('UTC')->subHours(25)]);
        config(['tradevector.messaging.email_notices' => true]);
        (new SendMessageAlert($old->id))->handle(app(ConversationAccess::class));
        Notification::assertNothingSent();
        $this->assertNotNull($first->fresh()->suppressed_at);
        $this->assertNotNull($old->fresh()->suppressed_at);
    }

    /** Una reserva ajena aún vigente impide dos entregas concurrentes del mismo aviso. */
    public function test_la_reserva_vigente_impide_una_segunda_entrega_y_expira(): void
    {
        $owner = $this->seller();
        $this->contact(User::factory()->create(), $this->published($owner));
        config(['tradevector.messaging.email_notices' => true]);
        $alert = MessageAlert::sole();
        $alert->update(['lease_until' => CarbonImmutable::now('UTC')->addMinute(), 'lease_token' => (string) Str::uuid()]);
        (new SendMessageAlert($alert->id))->handle(app(ConversationAccess::class));
        Notification::assertNothingSent();
        $alert->update(['lease_until' => CarbonImmutable::now('UTC')->subSecond()]);
        (new SendMessageAlert($alert->id))->handle(app(ConversationAccess::class));
        Notification::assertSentToTimes($owner, NewPrivateMessage::class, 1);
    }

    /** Un error de transporte libera la reserva, mantiene el mensaje y no incluye el error privado original en la cola. */
    public function test_un_fallo_de_correo_no_borra_el_mensaje_y_permita_reintentar(): void
    {
        $owner = $this->seller();
        $this->contact(User::factory()->create(), $this->published($owner));
        config(['tradevector.messaging.email_notices' => true]);
        Notification::shouldReceive('sendNow')->once()->andThrow(new \RuntimeException('ERROR-INTERNO-FICTICIO-DEL-TRANSPORTE'));
        $alert = MessageAlert::sole();
        try {
            (new SendMessageAlert($alert->id))->handle(app(ConversationAccess::class));
            $this->fail('Se esperaba un fallo simulado de correo.');
        } catch (\RuntimeException $exception) {
            $this->assertStringNotContainsString('ERROR-INTERNO-FICTICIO', $exception->getMessage());
        }
        $this->assertNull($alert->fresh()->lease_until);
        $this->assertNull($alert->fresh()->sent_at);
        $this->assertDatabaseCount('messages', 1);
    }

    /** El comando recupera salida pendiente, pero no repite una reserva recién encolada. */
    public function test_la_salida_persistida_se_recupera_sin_duplicar_encolado_reciente(): void
    {
        $this->contact(User::factory()->create(), $this->published($this->seller()));
        config(['tradevector.messaging.email_notices' => true]);
        Bus::fake();
        $this->artisan('app:dispatch-message-alerts')->assertSuccessful();
        $this->artisan('app:dispatch-message-alerts')->assertSuccessful();
        Bus::assertDispatchedTimes(SendMessageAlert::class, 1);
        $this->assertNotNull(MessageAlert::sole()->queued_at);
    }

    /** Desactivar el correo no afecta al historial o al aviso pendiente para su gestión posterior. */
    public function test_el_correo_esta_desactivado_por_defecto_y_no_impide_conversar(): void
    {
        $this->contact(User::factory()->create(), $this->published($this->seller()));
        Bus::fake();
        $this->assertFalse(config('tradevector.messaging.email_notices'));
        $this->assertFalse(app(MessageAlertDispatcher::class)->enqueue(MessageAlert::sole()->id));
        $this->artisan('app:dispatch-message-alerts')->assertSuccessful();
        Bus::assertNothingDispatched();
        $this->assertDatabaseCount('messages', 1);
        Notification::assertNothingSent();
    }
}
