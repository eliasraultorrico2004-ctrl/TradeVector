<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSellerProfileRequest;
use Illuminate\Http\RedirectResponse;

/** Crea el perfil propio de forma idempotente; la edición se realiza con Livewire y policy. */
class SellerProfileController extends Controller
{
    /** Un segundo envío recupera el perfil existente sin cambiar su propietario ni sus datos. */
    public function store(StoreSellerProfileRequest $request): RedirectResponse
    {
        $profile = $request->user()->sellerProfile()->firstOrCreate([], $request->validated());

        return redirect()->route('seller-profile.edit', $profile)->with('notice', 'Tu perfil de vendedor está disponible.');
    }
}
