<?php

namespace App\Services\Messaging;

use App\Models\Conversation;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** Comprobaciones compartidas de identidad, orden de bloqueo y estado de contacto. */
class ConversationAccess
{
    /**
     * Adquiere todas las cuentas en orden ascendente dentro de una transacción ya abierta.
     * Las mismas filas serializan envíos y bloqueos entre distintas conversaciones de una pareja.
     *
     * @return Collection<int, User> Cuentas frescas indexadas por ID.
     */
    public function lockAccounts(int ...$ids): Collection
    {
        $ids = array_values(array_unique($ids));
        sort($ids);
        $users = collect();
        foreach ($ids as $id) {
            $users->put($id, User::query()->lockForUpdate()->findOrFail($id));
        }

        return $users;
    }

    /** No basta una sesión previa: el estado y la verificación se revalidan antes de escribir. */
    public function operative(User $user): void
    {
        abort_unless($user->isActive() && $user->hasVerifiedEmail(), 403, 'La cuenta debe estar activa y tener correo verificado.');
    }

    /** Comprueba pertenencia sin conceder excepciones administrativas. */
    public function authorize(User $user, Conversation $conversation): void
    {
        Gate::forUser($user)->authorize('view', $conversation);
    }

    /** Un bloqueo en cualquiera de las dos direcciones impide nuevos mensajes. */
    public function blocked(int $first, int $second): bool
    {
        return UserBlock::between($first, $second)->exists();
    }

    /** Motivo genérico: no revela quién bloqueó ni el texto privado de una decisión de moderación. */
    public function unavailable(Conversation $conversation, User $actor, User $other): ?string
    {
        if (! $actor->isActive() || ! $actor->hasVerifiedEmail() || ! $other->isActive() || ! $other->hasVerifiedEmail()) {
            return 'El contacto no está disponible por el estado de alguna de las cuentas.';
        }
        if ($conversation->restricted_at) {
            return 'El contacto está restringido por moderación. El historial permanece disponible.';
        }
        if ($this->blocked($actor->id, $other->id)) {
            return 'No se pueden enviar mensajes mientras exista un bloqueo entre estas cuentas.';
        }

        return null;
    }
}
