<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** La privacidad depende de pertenencia; ningún rol interno actúa como bypass de una conversación. */
class ConversationPolicy
{
    /** Una cuenta operativa y verificada solo consulta su propio historial; los demás reciben 404. */
    public function view(User $user, Conversation $conversation): Response
    {
        return $user->isActive() && $user->hasVerifiedEmail() && $conversation->hasParticipant($user) ? Response::allow() : Response::denyAsNotFound();
    }
}
