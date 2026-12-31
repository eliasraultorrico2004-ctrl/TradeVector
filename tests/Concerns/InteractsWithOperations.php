<?php

namespace Tests\Concerns;

use App\Enums\StaffRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

/** Preparaciones ficticias de operación, separadas de cualquier cuenta del entorno local. */
trait InteractsWithOperations
{
    /** Reutiliza el desafío ficticio de moderación y añade administración explícita para probar separación de permisos. */
    protected function administrator(): User
    {
        $user = $this->moderator();
        $user->roles()->attach(Role::where('code', StaffRole::Administrator->value)->sole());
        $this->app['request']->setLaravelSession($this->app['session.store']);
        $this->app['request']->setUserResolver(fn () => auth()->user());

        return $user->fresh();
    }

    /** Nueva intención de actuación sensible sobre la versión de cuenta actualmente inspeccionada. */
    protected function accountInput(User $user, string $action = 'suspend'): array
    {
        return ['action' => $action, 'version' => $user->fresh()->operations_version, 'client_key' => (string) Str::uuid(), 'note' => 'Motivo ficticio documentado para comprobar la medida.'];
    }

    /** Contenido ficticio de soporte que permite comprobar representación escapada y cifrado. */
    protected function supportInput(array $overrides = []): array
    {
        return array_replace(['category' => 'technical', 'subject' => 'Consulta técnica ficticia', 'body' => 'Descripción ficticia del problema que necesita revisión.'], $overrides);
    }
}
