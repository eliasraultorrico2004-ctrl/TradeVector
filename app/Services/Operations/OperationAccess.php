<?php

namespace App\Services\Operations;

use App\Enums\Permission;
use App\Models\User;
use App\Support\StaffSession;
use Illuminate\Support\Facades\Gate;

/** Revalida permisos y desafío también en servicios, sin confiar solo en la ruta o el formulario. */
class OperationAccess
{
    /** La cuenta y el factor deben seguir vigentes en esta misma sesión, incluso después de bloquear filas. */
    public function authorize(User $actor, Permission $permission): void
    {
        $fresh = $actor->fresh();
        Gate::forUser($fresh)->authorize($permission->value);
        abort_unless(request()->user()?->id === $fresh->id && StaffSession::confirmed(request()), 403);
    }
}
