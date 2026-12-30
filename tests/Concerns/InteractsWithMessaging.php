<?php

namespace Tests\Concerns;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use App\Services\Messaging\MessagingWorkflow;
use Illuminate\Support\Str;

/** Escenarios ficticios reutilizables; nunca crean chats en la base local del proyecto. */
trait InteractsWithMessaging
{
    /** Mensaje inicial de longitud conocida con clave independiente por intención de envío. */
    protected function messageInput(array $overrides = []): array
    {
        return array_replace(['body' => 'Consulta ficticia sobre este producto.', 'client_message_id' => (string) Str::uuid()], $overrides);
    }

    /** Inicia mediante el servicio real, con anuncio previamente publicado y comprador independiente. */
    protected function contact(User $buyer, Listing $listing, array $overrides = []): Conversation
    {
        return app(MessagingWorkflow::class)->start($buyer, $listing, $this->messageInput($overrides));
    }
}
