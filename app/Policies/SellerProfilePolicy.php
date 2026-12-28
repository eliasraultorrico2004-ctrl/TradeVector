<?php

namespace App\Policies;

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Aísla perfiles privados por propietario; ni administración puede editarlos por su rol. */
class SellerProfilePolicy
{
    /** Solo cuentas operativas verificadas pueden crear su perfil. */
    public function create(User $user): bool
    {
        return $user->isActive() && $user->hasVerifiedEmail();
    }

    /** Oculta recursos ajenos para no facilitar enumeración de perfiles privados. */
    public function view(User $user, SellerProfile $sellerProfile): Response
    {
        return $this->update($user, $sellerProfile);
    }

    /** Revalida identidad, verificación y estado en cada edición, también en peticiones Livewire. */
    public function update(User $user, SellerProfile $sellerProfile): Response
    {
        return $this->create($user) && $sellerProfile->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
