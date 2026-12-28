<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\AuditEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Asigna o revoca un rol interno mediante una operación explícita de consola, nunca desde registro. */
class AssignStaffRole extends Command
{
    protected $signature = 'app:assign-role {email : Email de una cuenta existente} {role : moderator o administrator} {--revoke : Revocar en lugar de asignar} {--force : Confirmar explícitamente sin pregunta interactiva}';

    protected $description = 'Asigna o revoca un rol interno y registra la actuación sin crear credenciales.';

    /** Revalida el destino dentro de la transacción y no convierte un rol en acceso sin verificación o 2FA. */
    public function handle(): int
    {
        $roleCode = StaffRole::tryFrom((string) $this->argument('role'));
        $user = User::where('email', mb_strtolower(trim((string) $this->argument('email'))))->first();
        if (! $roleCode || ! $user) {
            $this->error('La cuenta o el código de rol no son válidos. No se realizó ningún cambio.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Esta operación cambia permisos internos. ¿Confirmas el cambio?', false)) {
            $this->info('Operación cancelada.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($user, $roleCode): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $role = Role::firstOrCreate(['code' => $roleCode->value], ['name' => $roleCode->label()]);
            $changed = $this->option('revoke')
                ? $lockedUser->roles()->detach($role->id) > 0
                : count($lockedUser->roles()->syncWithoutDetaching([$role->id])['attached']) > 0;

            if ($changed) {
                AuditEvent::create([
                    'actor_id' => null,
                    'action' => $this->option('revoke') ? 'role.revoked' : 'role.assigned',
                    'resource_type' => 'user', 'resource_id' => $lockedUser->id,
                    'metadata' => ['role' => $roleCode->value, 'channel' => 'console'], 'occurred_at' => now(),
                ]);
            }
        });

        $this->info('Operación completada. El acceso interno sigue exigiendo cuenta activa, correo verificado y 2FA en la sesión.');

        return self::SUCCESS;
    }
}
