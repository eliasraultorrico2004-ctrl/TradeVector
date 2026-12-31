<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Permission;
use App\Enums\StaffRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/** Cuenta autenticable: puede comprar y tener perfil de vendedor sin adquirir privilegios internos. */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** Solo estos campos se admiten por asignación masiva; estado y roles quedan fuera. */
    protected $fillable = ['name', 'email', 'password'];

    /** Coincide con el valor inicial de la migración y permite evaluar una cuenta recién creada. */
    protected $attributes = ['status' => 'active'];

    /** Nunca serializar credenciales, secretos TOTP ni códigos de recuperación. */
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /**
     * Convierte fechas, estado y contraseña mediante mecanismos del framework.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => AccountStatus::class,
            'two_factor_confirmed_at' => 'datetime',
            'operations_version' => 'integer',
            'excluded_from_pilot' => 'boolean',
        ];
    }

    /**
     * Perfil opcional: una cuenta sin perfil sigue siendo una cuenta compradora válida.
     *
     * @return HasOne<SellerProfile, $this>
     */
    public function sellerProfile(): HasOne
    {
        return $this->hasOne(SellerProfile::class);
    }

    /**
     * Roles internos asignados mediante operación administrativa explícita.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    /** Comprueba elegibilidad operativa sin depender del estado enviado por el navegador. */
    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    /** Consulta roles actuales para no conservar permisos revocados en una relación cargada. */
    public function isStaff(): bool
    {
        return $this->roles()->whereIn('code', array_column(StaffRole::cases(), 'value'))->exists();
    }

    /** Resuelve un permiso mediante la matriz central y roles persistidos, sin privilegio global. */
    public function hasPermission(Permission $permission): bool
    {
        if (! $this->isActive() || ! $this->hasVerifiedEmail()) {
            return false;
        }

        $allowedRoles = collect(config('tradevector.role_permissions', []))
            ->filter(fn (array $permissions): bool => in_array($permission->value, $permissions, true))
            ->keys()->all();

        return $this->roles()->whereIn('code', $allowedRoles)->exists();
    }
}
