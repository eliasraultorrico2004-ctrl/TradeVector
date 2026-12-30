<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\Messaging\ConversationAccess;
use App\Services\Messaging\MessagingWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Conversación autorizada con historial por cursor; los reintentos conservan su UUID hasta confirmar el envío. */
class ConversationThread extends Component
{
    #[Locked]
    public int $conversationId;

    #[Locked]
    public string $clientMessageId;

    #[Locked]
    public ?int $beforeId = null;

    #[Locked]
    public ?int $oldestVisibleId = null;

    #[Locked]
    public array $history = [];

    public string $body = '';

    /** Solo monta una conversación propia; el UUID público no sustituye esta autorización. */
    public function mount(Conversation $conversation): void
    {
        app(ConversationAccess::class)->authorize(auth()->user()->fresh(), $conversation);
        $this->conversationId = $conversation->id;
        $this->clientMessageId = (string) Str::uuid();
    }

    /** Conserva texto y clave si falla; al confirmar vacía el editor y vuelve al historial reciente. */
    public function sendMessage(): void
    {
        $conversation = $this->authorized();
        app(MessagingWorkflow::class)->send(auth()->user()->fresh(), $conversation, ['body' => $this->body, 'client_message_id' => $this->clientMessageId]);
        $this->body = '';
        $this->clientMessageId = (string) Str::uuid();
        $this->latest();
        session()->flash('message_sent', 'Mensaje guardado. Los avisos son independientes de su entrega.');
    }

    /** La interfaz reconoce solo el ID que ya mostraba, no el último que pueda aparecer durante esta petición. */
    public function refreshMessages(?int $lastVisibleId = null): void
    {
        $conversation = $this->authorized();
        if ($lastVisibleId) {
            app(MessagingWorkflow::class)->markRead(auth()->user()->fresh(), $conversation, $lastVisibleId);
        }
    }

    /** Cambia la página mediante un cursor estable que no se desplaza al llegar nuevos mensajes. */
    public function older(): void
    {
        $this->authorized();
        if ($this->oldestVisibleId) {
            $this->history[] = $this->beforeId;
            $this->beforeId = $this->oldestVisibleId;
        }
    }

    /** Regresa al cursor anterior sin permitir un identificador elegido por formulario. */
    public function newer(): void
    {
        $this->authorized();
        if ($this->history) {
            $this->beforeId = array_pop($this->history);
        }
    }

    /** Abre las entradas más recientes; la lectura se reconoce después de mostrarlas. */
    public function latest(): void
    {
        $this->authorized();
        $this->beforeId = null;
        $this->history = [];
    }

    /** Un bloqueo preserva el historial y afecta a todas las conversaciones de esa pareja. */
    public function blockContact(): void
    {
        app(MessagingWorkflow::class)->block(auth()->user()->fresh(), $this->authorized(), true);
    }

    /** No retira un bloqueo que haya creado la otra persona. */
    public function unblockContact(): void
    {
        app(MessagingWorkflow::class)->block(auth()->user()->fresh(), $this->authorized(), false);
    }

    /** Consulta texto únicamente después de comprobar pertenencia en esta petición. */
    public function render(): View
    {
        $conversation = $this->authorized();
        $actor = auth()->user()->fresh();
        $other = User::with('sellerProfile')->findOrFail($conversation->otherUserId($actor));
        $pageSize = config('tradevector.messaging.page_size');
        $items = $conversation->messages()->when($this->beforeId, fn ($query) => $query->where('id', '<', $this->beforeId))->orderByDesc('id')->limit($pageSize + 1)->get();
        $hasOlder = $items->count() > $pageSize;
        $messages = $items->take($pageSize)->reverse()->values();
        $this->oldestVisibleId = $messages->first()?->id;
        $lastVisibleId = $messages->last()?->id;
        $otherReadId = $conversation->participants()->where('user_id', $other->id)->value('last_read_message_id') ?? 0;

        return view('livewire.conversation-thread', [
            'conversation' => $conversation, 'messages' => $messages, 'hasOlder' => $hasOlder, 'lastVisibleId' => $lastVisibleId,
            'peerName' => $other->sellerProfile?->public_name ?? 'Persona interesada', 'otherReadId' => $otherReadId,
            'mineBlocked' => UserBlock::where('blocker_id', $actor->id)->where('blocked_id', $other->id)->exists(),
            'unavailable' => app(ConversationAccess::class)->unavailable($conversation, $actor, $other),
            'listingVisible' => Listing::visible()->whereKey($conversation->listing_id)->exists(),
        ])->layout('components.layouts.app', ['title' => 'Conversación privada']);
    }

    /** Se invoca desde cada acción y render; no depende del montaje inicial ni de controles ocultos del navegador. */
    private function authorized(): Conversation
    {
        $conversation = Conversation::findOrFail($this->conversationId);
        app(ConversationAccess::class)->authorize(auth()->user()->fresh(), $conversation);

        return $conversation;
    }
}
