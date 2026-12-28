<?php

namespace App\Services\Listings;

use App\Enums\ProductCondition;
use App\Models\Locality;
use App\Models\Subcategory;
use App\Support\BobAmount;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Contrato único de contenido para guardar, enviar y volver a comprobar antes de aprobar. */
class ListingInput
{
    /**
     * Devuelve exclusivamente campos persistibles, sin propietario, estado o categoría redundante.
     * Los borradores admiten campos vacíos, pero nunca tipos inválidos o valores fuera de catálogo.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException Si contenido, pertenencias, condición o número de fotos incumplen RP-02 a RP-05.
     */
    public function validate(array $input, bool $complete, int $imageCount): array
    {
        foreach (['title', 'description', 'refurbishment_details'] as $key) {
            if (isset($input[$key]) && is_string($input[$key])) {
                $input[$key] = trim($input[$key]);
                if ($input[$key] === '') {
                    $input[$key] = null;
                }
            }
        }
        $required = $complete ? 'required' : 'nullable';
        $limits = config('tradevector.listings');
        $validated = Validator::make($input, [
            'title' => [$required, 'string', 'min:'.($complete ? $limits['title_min'] : 0), 'max:'.$limits['title_max']],
            'description' => [$required, 'string', 'min:'.($complete ? $limits['description_min'] : 0), 'max:'.$limits['description_max']],
            'category_id' => [$required, 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'subcategory_id' => [$required, 'integer', Rule::exists('subcategories', 'id')->where('is_active', true)],
            'department_id' => [$required, 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'locality_id' => [$required, 'integer', Rule::exists('localities', 'id')->where('is_active', true)],
            'condition' => [$required, Rule::enum(ProductCondition::class)],
            'refurbishment_details' => ['nullable', 'string', 'max:1000'],
            'is_negotiable' => ['sometimes', 'boolean'],
        ])->validate();

        $subcategory = ! empty($validated['subcategory_id']) ? Subcategory::with('category')->findOrFail($validated['subcategory_id']) : null;
        $locality = ! empty($validated['locality_id']) ? Locality::with('department')->findOrFail($validated['locality_id']) : null;
        if ($subcategory && (! $subcategory->category->is_active || $subcategory->category_id !== (int) ($validated['category_id'] ?? 0))) {
            throw ValidationException::withMessages(['subcategory_id' => 'La subcategoría debe estar habilitada y pertenecer a la categoría seleccionada.']);
        }
        if ($locality && (! $locality->department->is_active || $locality->department_id !== (int) ($validated['department_id'] ?? 0))) {
            throw ValidationException::withMessages(['locality_id' => 'El municipio/TIOC debe pertenecer al departamento seleccionado.']);
        }
        if (($validated['condition'] ?? null) === ProductCondition::Refurbished->value) {
            if (! $subcategory || ($subcategory->category->code !== 'TEC' && ! in_array($subcategory->code, ['HOG-02', 'HOG-03'], true))) {
                throw ValidationException::withMessages(['condition' => 'Reacondicionado solo se admite en Tecnología y electrodomésticos.']);
            }
            if ($complete && mb_strlen($validated['refurbishment_details'] ?? '') < 20) {
                throw ValidationException::withMessages(['refurbishment_details' => 'Explica la intervención realizada con al menos 20 caracteres.']);
            }
        }
        if ($imageCount > $limits['max_images'] || ($complete && $imageCount < $limits['min_images'])) {
            throw ValidationException::withMessages(['photos' => 'La oferta debe tener entre '.$limits['min_images'].' y '.$limits['max_images'].' fotografías al enviarla a revisión.']);
        }
        $price = $input['price'] ?? null;
        $minor = $price === null || $price === '' ? null : BobAmount::parse($price);
        if ($complete && $minor === null) {
            throw ValidationException::withMessages(['price' => 'Indica un precio público positivo en BOB.']);
        }

        return [
            'title' => $validated['title'] ?? null, 'description' => $validated['description'] ?? null,
            'subcategory_id' => $subcategory?->id, 'locality_id' => $locality?->id,
            'condition' => $validated['condition'] ?? null, 'refurbishment_details' => $validated['refurbishment_details'] ?? null,
            'is_negotiable' => (bool) ($validated['is_negotiable'] ?? false), 'price_minor' => $minor, 'currency' => 'BOB',
        ];
    }
}
