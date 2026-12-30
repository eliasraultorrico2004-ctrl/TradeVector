<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Services\Messaging\ConversationAccess;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/** Bandeja privada paginada; cada consulta filtra pertenencia antes de cargar mensajes o interlocutores. */
class MessageInbox extends Component
{
    use WithPagination;

    /** La consulta periódica revalida cuenta; no marca conversaciones cerradas como consultadas. */
    public function refreshMessages(?int $lastVisibleId = null): void
    {
        app(ConversationAccess::class)->operative(auth()->user()->fresh());
    }

    /** Recuenta pendientes propios sin otorgar un listado global a los roles internos. */
    public function render(): View
    {
        $user = auth()->user()->fresh();
        app(ConversationAccess::class)->operative($user);
        $conversations = Conversation::forUser($user->id)->with(['lastMessage', 'participants.user.sellerProfile'])
            ->withCount(['messages as unread_count' => fn ($query) => $query->where('sender_id', '!=', $user->id)
                ->whereRaw('messages.id > COALESCE((SELECT last_read_message_id FROM conversation_participants WHERE conversation_participants.conversation_id = conversations.id AND conversation_participants.user_id = ?), 0)', [$user->id])])
            ->orderByDesc('last_message_id')->paginate(20);

        return view('livewire.message-inbox', compact('conversations'))->layout('components.layouts.app', ['title' => 'Mis mensajes']);
    }
}
