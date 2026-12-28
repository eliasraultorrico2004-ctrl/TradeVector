<?php

namespace App\Livewire;

use App\Enums\SellerType;
use App\Models\SellerProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Editor del perfil propio: el identificador queda bloqueado y se autoriza de nuevo cada guardado. */
class EditSellerProfile extends Component
{
    #[Locked]
    public int $profileId;

    public string $publicName = '';

    public string $sellerType = '';

    public string $bio = '';

    /** Solo monta un perfil accesible para la cuenta autenticada. */
    public function mount(SellerProfile $sellerProfile): void
    {
        $this->authorize('update', $sellerProfile);
        $this->profileId = $sellerProfile->id;
        $this->publicName = $sellerProfile->public_name;
        $this->sellerType = $sellerProfile->seller_type->value;
        $this->bio = $sellerProfile->bio ?? '';
    }

    /** Valida y persiste campos permitidos sin aceptar un propietario o rol nuevos. */
    public function save(): void
    {
        $profile = SellerProfile::findOrFail($this->profileId);
        $this->authorize('update', $profile);
        $validated = $this->validate([
            'publicName' => ['required', 'string', 'max:100'],
            'sellerType' => ['required', Rule::enum(SellerType::class)],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $profile->update([
            'public_name' => $validated['publicName'],
            'seller_type' => $validated['sellerType'],
            'bio' => $validated['bio'],
        ]);
        session()->flash('profile_saved', 'Cambios guardados. Tu tipo de vendedor es una declaración, no una certificación.');
    }

    /** Presenta el editor con el mismo layout accesible del resto de la aplicación. */
    public function render(): View
    {
        return view('livewire.edit-seller-profile')->layout('components.layouts.app', ['title' => 'Perfil de vendedor']);
    }
}
