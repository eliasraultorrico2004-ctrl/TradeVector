<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Listing;
use App\Models\SellerProfile;
use App\Models\User;
use App\Policies\ListingPolicy;
use App\Policies\SellerProfilePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Registra permisos del dominio sin un bypass global para administradores. */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Reserva el registro de servicios propios; no introduce dependencias implícitas.
     */
    public function register(): void {}

    /**
     * Asocia policies y permisos separados; una cuenta interna no puede editar perfiles ajenos.
     */
    public function boot(): void
    {
        Gate::policy(SellerProfile::class, SellerProfilePolicy::class);
        Gate::policy(Listing::class, ListingPolicy::class);
        Gate::define('staff.access', fn (User $user): bool => $user->isActive() && $user->hasVerifiedEmail() && $user->isStaff());

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }
    }
}
