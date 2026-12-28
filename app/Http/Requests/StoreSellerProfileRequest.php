<?php

namespace App\Http\Requests;

use App\Enums\SellerType;
use App\Models\SellerProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Entrada del alta de perfil; propietario, roles y estado nunca proceden del formulario. */
class StoreSellerProfileRequest extends FormRequest
{
    /** Exige elegibilidad operativa además de la sesión autenticada de la ruta. */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SellerProfile::class) ?? false;
    }

    /** Campos públicos mínimos; no se recogen documentos o domicilios antes de definir su política. */
    public function rules(): array
    {
        return [
            'public_name' => ['required', 'string', 'max:100'],
            'seller_type' => ['required', Rule::enum(SellerType::class)],
            'bio' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
