<?php

namespace App\Services\Listings;

use App\Enums\ProductCondition;
use App\Enums\SellerType;
use App\Models\Category;
use App\Models\Department;
use App\Models\Listing;
use App\Models\ListingRevision;
use App\Models\Locality;
use App\Models\Subcategory;
use App\Support\BobAmount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Consulta paginada y parametrizada del catálogo; ningún filtro puede ampliar la visibilidad pública. */
class CatalogQuery
{
    /** Catálogos activos compartidos por filtros y formulario; no se consulta una API externa al navegar. */
    public function options(): array
    {
        return [
            'categories' => Category::where('is_active', true)->orderBy('position')->get(),
            'subcategories' => Subcategory::where('is_active', true)->whereHas('category', fn (Builder $query) => $query->where('is_active', true))->orderBy('position')->get(),
            'departments' => Department::where('is_active', true)->orderBy('code')->get(),
            'localities' => Locality::where('is_active', true)->whereHas('department', fn (Builder $query) => $query->where('is_active', true))->orderBy('name')->get(),
        ];
    }

    /** Valida filtros antes de componer SQL y conserva literal %, _ y ! en búsquedas de texto. */
    public function build(array $input): Builder
    {
        $filters = Validator::make($input, [
            'q' => ['nullable', 'string', 'max:150'], 'category' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'subcategory' => ['nullable', 'integer', Rule::exists('subcategories', 'id')->where('is_active', true)],
            'department' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'locality' => ['nullable', 'integer', Rule::exists('localities', 'id')->where('is_active', true)],
            'condition' => ['nullable', Rule::enum(ProductCondition::class)],
            'seller_type' => ['nullable', Rule::enum(SellerType::class)],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ])->validate();
        if (! empty($filters['category']) && ! empty($filters['subcategory']) && ! Subcategory::whereKey($filters['subcategory'])->where('category_id', $filters['category'])->exists()) {
            throw ValidationException::withMessages(['subcategory' => 'Selecciona una subcategoría de la categoría elegida.']);
        }
        if (! empty($filters['department']) && ! empty($filters['locality']) && ! Locality::whereKey($filters['locality'])->where('department_id', $filters['department'])->exists()) {
            throw ValidationException::withMessages(['locality' => 'Selecciona un municipio/TIOC del departamento elegido.']);
        }
        $minimum = isset($input['min_price']) && $input['min_price'] !== '' ? BobAmount::parse($input['min_price'], 'min_price', true) : null;
        $maximum = isset($input['max_price']) && $input['max_price'] !== '' ? BobAmount::parse($input['max_price'], 'max_price', true) : null;
        if ($minimum !== null && $maximum !== null && $minimum > $maximum) {
            throw ValidationException::withMessages(['max_price' => 'El precio máximo debe ser igual o mayor que el mínimo.']);
        }
        $query = Listing::visible()->with(['seller.sellerProfile', 'currentRevision.subcategory.category', 'currentRevision.locality.department', 'currentRevision.images.asset']);
        if (! empty($filters['seller_type'])) {
            $query->whereHas('seller.sellerProfile', fn (Builder $profile) => $profile->where('seller_type', $filters['seller_type']));
        }
        $query->whereHas('currentRevision', function (Builder $revision) use ($filters, $minimum, $maximum): void {
            if (! empty($filters['q'])) {
                $term = Str::ascii(mb_strtolower(trim($filters['q'])));
                $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
                $revision->whereRaw("search_text LIKE ? ESCAPE '!'", ['%'.$term.'%']);
            }
            foreach (['subcategory' => 'subcategory_id', 'locality' => 'locality_id', 'condition' => 'condition'] as $filter => $column) {
                if (! empty($filters[$filter])) {
                    $revision->where($column, $filters[$filter]);
                }
            }
            if (! empty($filters['category'])) {
                $revision->whereHas('subcategory', fn (Builder $sub) => $sub->where('category_id', $filters['category']));
            }
            if (! empty($filters['department'])) {
                $revision->whereHas('locality', fn (Builder $place) => $place->where('department_id', $filters['department']));
            }
            if ($minimum !== null) {
                $revision->where('price_minor', '>=', $minimum);
            }
            if ($maximum !== null) {
                $revision->where('price_minor', '<=', $maximum);
            }
        });
        if (in_array($filters['sort'] ?? '', ['price_asc', 'price_desc'], true)) {
            $query->orderBy(ListingRevision::select('price_minor')->whereColumn('listing_revisions.id', 'listings.current_revision_id'), $filters['sort'] === 'price_asc' ? 'asc' : 'desc');
        } else {
            $query->orderByDesc('published_at');
        }

        return $query->orderByDesc('id');
    }
}
