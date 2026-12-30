<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\TestCase;

/** Reglas relacionales comprobadas por SQL directo, independientes de validación y policies de aplicación. */
class MessagingIntegrityTest extends TestCase
{
    use InteractsWithListings, InteractsWithMessaging, RefreshDatabase;

    /** Referencias mínimas aisladas, con las mismas migraciones que usa la aplicación. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** La base rechaza una tercera función de participante, no solo un formulario de la interfaz. */
    public function test_no_cabe_un_tercer_participante_con_otro_rol(): void
    {
        $conversation = $this->contact(User::factory()->create(), $this->published($this->seller()));
        $third = User::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('conversation_participants')->insert(['conversation_id' => $conversation->id, 'user_id' => $third->id, 'participant_role' => 'observer']);
    }

    /** La combinación anuncio/vendedor debe ser la real y el comprador debe ser una persona diferente. */
    public function test_la_base_rechaza_una_conversacion_consigo_mismo(): void
    {
        $owner = $this->seller();
        $listing = $this->published($owner);
        $this->expectException(QueryException::class);
        DB::table('conversations')->insert(['public_id' => (string) Str::uuid(), 'listing_id' => $listing->id, 'seller_id' => $owner->id, 'buyer_id' => $owner->id, 'listing_title_snapshot' => 'Oferta ficticia', 'started_at' => now('UTC'), 'last_message_at' => now('UTC')]);
    }

    /** El remitente queda vinculado por clave compuesta a la conversación, incluso sin pasar por el servicio. */
    public function test_un_mensaje_no_puede_tener_un_remitente_ajeno(): void
    {
        $conversation = $this->contact(User::factory()->create(), $this->published($this->seller()));
        $third = User::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('messages')->insert(['public_id' => (string) Str::uuid(), 'conversation_id' => $conversation->id, 'sender_id' => $third->id, 'client_message_id' => (string) Str::uuid(), 'body' => 'Dato ficticio inválido para la restricción.', 'sent_at' => now('UTC')]);
    }

    /** Los cursores no pueden apuntar a mensajes de otra conversación mediante una actualización directa. */
    public function test_la_base_rechaza_un_cursor_ajeno(): void
    {
        $listing = $this->published($this->seller());
        $first = $this->contact(User::factory()->create(), $listing);
        $second = $this->contact(User::factory()->create(), $listing);
        $this->expectException(QueryException::class);
        DB::table('conversation_participants')->where('conversation_id', $first->id)->update(['last_read_message_id' => $second->last_message_id]);
    }
}
