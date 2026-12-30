<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Livewire\ConversationThread;
use App\Livewire\MessageInbox;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use App\Services\Messaging\MessagingWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\TestCase;

/** Contacto real, privacidad por recurso, idempotencia, estados y lectura sin confiar en el navegador. */
class MessagingTest extends TestCase
{
    use InteractsWithListings, InteractsWithMessaging, RefreshDatabase;

    /** Cada escenario utiliza catálogo ficticio y archivos aislados. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** Una entrada nueva no desplaza la página antigua que el usuario está consultando por cursor. */
    public function test_el_historial_por_cursor_permanece_estable_ante_nuevos_mensajes(): void
    {
        config(['tradevector.messaging.page_size' => 2]);
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing, ['body' => 'Entrada ficticia inicial.']);
        foreach ([2, 3, 4, 5] as $number) {
            app(MessagingWorkflow::class)->send($buyer, $conversation, $this->messageInput(['body' => 'Entrada ficticia número '.$number]));
        }
        $component = Livewire::actingAs($owner)->test(ConversationThread::class, ['conversation' => $conversation]);
        $component->assertSee('Entrada ficticia número 5')->assertDontSee('Entrada ficticia número 2')->call('older')->assertSee('Entrada ficticia número 2')->assertSee('Entrada ficticia número 3');
        app(MessagingWorkflow::class)->send($buyer, $conversation, $this->messageInput(['body' => 'Entrada ficticia nueva número 6']));
        $component->call('refreshMessages')->assertSee('Entrada ficticia número 2')->assertSee('Entrada ficticia número 3')->assertDontSee('Entrada ficticia nueva número 6');
        $component->call('latest')->assertSee('Entrada ficticia nueva número 6')->assertDontSee('Entrada ficticia número 2');
    }

    /** Abrir un formulario no crea chats vacíos y el alta ignora identidades proporcionadas por el cliente. */
    public function test_contactar_guarda_dos_participantes_y_un_mensaje_sin_confiar_en_remitentes_del_formulario(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($buyer)->get(route('messages.compose', $listing))->assertOk();
        $this->assertDatabaseCount('conversations', 0);
        $this->post(route('messages.start', $listing), $this->messageInput(['sender_id' => $other->id, 'seller_id' => $other->id, 'participants' => [$other->id]]))->assertRedirect();
        $conversation = Conversation::sole();
        $this->assertSame($buyer->id, $conversation->buyer_id);
        $this->assertSame($listing->seller_id, $conversation->seller_id);
        $this->assertSame(['buyer' => $buyer->id, 'seller' => $listing->seller_id], $conversation->participants()->orderBy('participant_role')->pluck('user_id', 'participant_role')->all());
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('message_alerts', 1);
        $this->assertSame($buyer->id, $conversation->messages()->sole()->sender_id);
    }

    /** Reintentar el mismo envío no duplica conversación, mensaje, cuota o aviso pendiente. */
    public function test_el_primer_envio_y_los_reintentos_son_idempotentes(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $input = $this->messageInput();
        $this->actingAs($buyer)->post(route('messages.start', $listing), $input)->assertRedirect();
        $this->post(route('messages.start', $listing), $input)->assertRedirect();
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('message_alerts', 1);
        $this->get(route('messages.compose', $listing))->assertRedirect(route('messages.show', Conversation::sole()));
        $this->post(route('messages.start', $listing), array_replace($input, ['body' => 'Texto diferente con una clave ya usada.']))->assertStatus(409);
    }

    /** Se prohíbe contacto propio y contactar ofertas ocultas; una cuenta sin verificar no llega al formulario. */
    public function test_se_exigen_oferta_publica_cuentas_operativas_y_dos_personas_distintas(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $this->actingAs($owner)->post(route('messages.start', $listing), $this->messageInput())->assertStatus(422);
        $this->actingAs(User::factory()->unverified()->create())->get(route('messages.compose', $listing))->assertRedirect(route('verification.notice'));
        $draft = $this->listing($owner, ['intent' => 'save']);
        $this->actingAs(User::factory()->create())->post(route('messages.start', $draft), $this->messageInput())->assertNotFound();
    }

    /** La bandeja, URL y componente no exponen mensajes a terceros, aunque tengan rol de administración. */
    public function test_solo_los_participantes_pueden_leer_la_conversacion(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing, ['body' => 'MENSAJE-PRIVADO-FICTICIO-NO-AJENO']);
        $this->actingAs(User::factory()->create())->get(route('messages.show', $conversation))->assertNotFound();
        Livewire::test(MessageInbox::class)->assertDontSee('MENSAJE-PRIVADO-FICTICIO-NO-AJENO');
        $moderator = $this->moderator();
        $this->get(route('messages.show', $conversation))->assertNotFound();
        Livewire::actingAs($moderator)->test(ConversationThread::class, ['conversation' => $conversation])->assertNotFound();
        $this->actingAs($buyer)->get(route('messages.show', $conversation))->assertOk()->assertSee('MENSAJE-PRIVADO-FICTICIO-NO-AJENO');
    }

    /** La misma policy se vuelve a aplicar al enviar; no basta conocer el identificador. */
    public function test_un_tercero_no_envia_mediante_el_servicio_o_livewire(): void
    {
        $listing = $this->published($this->seller());
        $conversation = $this->contact(User::factory()->create(), $listing);
        $this->expectException(AuthorizationException::class);
        app(MessagingWorkflow::class)->send(User::factory()->create(), $conversation, $this->messageInput());
    }

    /** El historial persiste cifrado y no se filtra al serializar accidentalmente el modelo. */
    public function test_el_texto_se_cifra_y_no_se_incluye_en_la_serializacion_del_modelo(): void
    {
        $listing = $this->published($this->seller());
        $conversation = $this->contact(User::factory()->create(), $listing, ['body' => 'TEXTO-PRIVADO-FICTICIO']);
        $message = $conversation->messages()->sole();
        $this->assertSame('TEXTO-PRIVADO-FICTICIO', $message->body);
        $this->assertStringNotContainsString('TEXTO-PRIVADO-FICTICIO', DB::table('messages')->value('body'));
        $this->assertArrayNotHasKey('body', $message->toArray());
    }

    /** Los límites cuentan Unicode y no hay transporte de archivos ni mensajes vacíos. */
    public function test_se_rechazan_textos_vacios_excesivos_y_adjuntos(): void
    {
        $listing = $this->published($this->seller());
        $this->actingAs(User::factory()->create());
        foreach (['', '   ', str_repeat('ñ', 2001)] as $body) {
            $this->post(route('messages.start', $listing), $this->messageInput(['body' => $body]))->assertSessionHasErrors('body');
        }
        $this->post(route('messages.start', $listing), $this->messageInput(['file' => UploadedFile::fake()->create('adjunto.txt', 1)]))->assertSessionHasErrors('body');
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('conversations', 0);
    }

    /** Un script se muestra literalmente, sin convertirse en HTML ejecutable del interlocutor. */
    public function test_el_html_del_mensaje_siempre_se_escapa(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing, ['body' => '<script>ficticio()</script>']);
        $this->actingAs($buyer)->get(route('messages.show', $conversation))->assertOk()->assertSee('&lt;script&gt;ficticio()&lt;/script&gt;', false)->assertDontSee('<script>ficticio()</script>', false);
    }

    /** Reintentar después de bloquear devuelve la confirmación anterior; una clave nueva no crea otro mensaje. */
    public function test_un_bloqueo_en_cualquier_direccion_impide_enviar_sin_borrar_historial(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $input = $this->messageInput();
        $conversation = app(MessagingWorkflow::class)->start($buyer, $listing, $input);
        app(MessagingWorkflow::class)->block($owner, $conversation, true);
        $this->actingAs($buyer)->post(route('messages.start', $listing), $input)->assertRedirect();
        $this->post(route('messages.start', $listing), $this->messageInput())->assertSessionHasErrors('body');
        $this->get(route('messages.show', $conversation))->assertOk()->assertSee('Consulta ficticia');
        $this->assertDatabaseCount('messages', 1);
    }

    /** Retirar un bloqueo propio no anula la decisión independiente de la otra cuenta. */
    public function test_desbloquear_no_elimina_el_bloqueo_del_interlocutor(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $workflow = app(MessagingWorkflow::class);
        $workflow->block($buyer, $conversation, true);
        $workflow->block($owner, $conversation, true);
        $workflow->block($buyer, $conversation, false);
        $this->assertDatabaseCount('user_blocks', 1);
        $this->assertDatabaseHas('user_blocks', ['blocker_id' => $owner->id, 'blocked_id' => $buyer->id]);
        Livewire::actingAs($buyer)->test(ConversationThread::class, ['conversation' => $conversation])->assertDontSee('Enviar mensaje');
    }

    /** Una retirada oculta versiones nuevas, pero la conversación conserva solo el título público inicial y puede continuar. */
    public function test_las_conversaciones_existentes_continuan_tras_pausar_sin_admitir_nuevos_contactos(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $this->actingAs($owner)->post(route('listings.transition', $listing), ['action' => 'pause', 'version' => $listing->version])->assertRedirect();
        Livewire::actingAs($buyer)->test(ConversationThread::class, ['conversation' => $conversation])->set('body', 'Consulta posterior sobre la oferta pausada.')->call('sendMessage')->assertHasNoErrors()->assertSee('Consulta posterior');
        $this->actingAs(User::factory()->create())->post(route('messages.start', $listing), $this->messageInput())->assertNotFound();
        $this->assertDatabaseCount('messages', 2);
    }

    /** Una suspensión posterior al montaje invalida también la acción Livewire, no solo los enlaces de navegación. */
    public function test_suspender_una_cuenta_impide_nuevos_mensajes(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $owner->forceFill(['status' => AccountStatus::Suspended])->save();
        Livewire::actingAs($buyer)->test(ConversationThread::class, ['conversation' => $conversation])->set('body', 'No debe guardarse este mensaje.')->call('sendMessage')->assertHasErrors('body');
        $this->assertDatabaseCount('messages', 1);
    }

    /** El formulario mantiene la clave hasta confirmar; el segundo envío idéntico no duplica datos. */
    public function test_livewire_envia_y_rota_la_clave_solo_tras_confirmar(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $component = Livewire::actingAs($buyer)->test(ConversationThread::class, ['conversation' => $conversation]);
        $key = $component->get('clientMessageId');
        $component->set('body', 'Respuesta ficticia desde el componente.')->call('sendMessage')->assertHasNoErrors()->assertSet('body', '');
        $this->assertNotSame($key, $component->get('clientMessageId'));
        $this->assertDatabaseCount('messages', 2);
        app(MessagingWorkflow::class)->send($buyer, $conversation, ['client_message_id' => $key, 'body' => 'Respuesta ficticia desde el componente.']);
        $this->assertDatabaseCount('messages', 2);
    }

    /** Una consulta reconoce el último mensaje ya mostrado, sin consumir otro que llegó después. */
    public function test_el_cursor_no_marca_como_consultado_un_mensaje_llegado_despues(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $buyer = User::factory()->create();
        $conversation = $this->contact($buyer, $listing);
        $oldId = $conversation->last_message_id;
        $new = app(MessagingWorkflow::class)->send($buyer, $conversation, $this->messageInput(['body' => 'Mensaje nuevo todavía no entregado al DOM.']));
        Livewire::actingAs($owner)->test(ConversationThread::class, ['conversation' => $conversation])->call('refreshMessages', $oldId)->assertHasNoErrors();
        $this->assertSame($oldId, ConversationParticipant::where('conversation_id', $conversation->id)->where('user_id', $owner->id)->value('last_read_message_id'));
        $this->assertGreaterThan($oldId, $new->id);
        Livewire::test(MessageInbox::class)->assertSee('1 sin consultar');
    }

    /** Un cursor ajeno no cambia el estado de lectura ni revela su contenido. */
    public function test_un_cursor_de_otra_conversacion_es_rechazado(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $first = $this->contact($buyer, $listing);
        $second = $this->contact(User::factory()->create(), $listing);
        Livewire::actingAs($buyer)->test(ConversationThread::class, ['conversation' => $first])->call('refreshMessages', $second->last_message_id)->assertNotFound();
    }

    /** La ventana de envío cuenta filas confirmadas y deja reintentar al expirar; las repeticiones no consumen plazas. */
    public function test_los_limites_de_mensajes_utilizan_ventana_movil_y_no_cuentan_reintentos(): void
    {
        config(['tradevector.messaging.messages_per_minute' => 1]);
        $this->freezeSecond();
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        $input = $this->messageInput();
        $conversation = app(MessagingWorkflow::class)->start($buyer, $listing, $input);
        $this->actingAs($buyer)->post(route('messages.start', $listing), $input)->assertRedirect();
        $this->post(route('messages.start', $listing), $this->messageInput())->assertSessionHasErrors('body');
        $this->travel(60)->seconds();
        $this->post(route('messages.start', $listing), $this->messageInput())->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('messages', 2);
    }

    /** La cuota de contactos se aplica a diferentes anuncios y no impide seguir conversaciones propias existentes. */
    public function test_el_cupo_de_contactos_no_impide_recuperar_un_chat_existente(): void
    {
        config(['tradevector.messaging.new_conversations_24h' => 1]);
        $owner = $this->seller();
        $first = $this->published($owner);
        $second = $this->published($owner);
        $buyer = User::factory()->create();
        $this->contact($buyer, $first);
        $this->actingAs($buyer)->post(route('messages.start', $second), $this->messageInput())->assertSessionHasErrors('body');
        $this->post(route('messages.start', $first), $this->messageInput())->assertRedirect();
        $this->assertDatabaseCount('conversations', 1);
    }
}
