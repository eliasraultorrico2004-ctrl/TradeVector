<?php

namespace Tests\Feature;

use App\Jobs\SendMessageAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithListings;
use Tests\Concerns\InteractsWithMessaging;
use Tests\TestCase;

/** Commit y rollback reales: no usa la transacción envolvente de RefreshDatabase para simular callbacks posteriores. */
class MessageOutboxCommitTest extends TestCase
{
    use DatabaseMigrations, InteractsWithListings, InteractsWithMessaging;

    /** Usa únicamente la base de pruebas configurada y referencias ficticias. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareListings();
    }

    /** Antes del commit no se despacha; después se publica solo el identificador del aviso. */
    public function test_el_aviso_solo_se_encola_despues_del_commit(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        config(['tradevector.messaging.email_notices' => true]);
        Bus::fake();
        DB::beginTransaction();
        $this->contact($buyer, $listing);
        Bus::assertNothingDispatched();
        DB::commit();
        Bus::assertDispatchedTimes(SendMessageAlert::class, 1);
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('message_alerts', 1);
    }

    /** Un rollback elimina conversación, mensaje y aviso juntos y nunca publica un correo de datos no confirmados. */
    public function test_revertir_el_envio_no_deja_mensajes_o_avisos_huerfanos(): void
    {
        $listing = $this->published($this->seller());
        $buyer = User::factory()->create();
        config(['tradevector.messaging.email_notices' => true]);
        Bus::fake();
        DB::beginTransaction();
        $this->contact($buyer, $listing);
        DB::rollBack();
        Bus::assertNothingDispatched();
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('message_alerts', 0);
        $this->assertDatabaseCount('conversations', 0);
    }
}
