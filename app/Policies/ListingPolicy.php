<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Separa propiedad, publicación y revisión; el rol interno no permite editar anuncios ajenos. */
class ListingPolicy
{
    /** Una cuenta operativa verificada necesita su perfil antes de ofrecer productos. */
    public function create(User $user): bool
    {
        return $user->isActive() && $user->hasVerifiedEmail() && $user->sellerProfile()->exists();
    }

    /** Las vistas privadas de ofertas ajenas responden como inexistentes, incluso para administradores. */
    public function update(User $user, Listing $listing): Response
    {
        return $this->create($user) && $listing->seller_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /** La revisión requiere permiso explícito y nunca permite decidir sobre una oferta propia. */
    public function review(User $user, Listing $listing): bool
    {
        return $user->hasPermission(Permission::ReviewListings) && $listing->seller_id !== $user->id;
    }
}
