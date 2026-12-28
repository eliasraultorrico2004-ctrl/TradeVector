<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Instantánea de contenido, incompleta solo si es borrador; nunca se actualiza tras guardarla. */
class ListingRevision extends Model
{
    public $timestamps = false;

    protected $fillable = ['listing_id', 'revision_number', 'created_by', 'title', 'description', 'search_text', 'subcategory_id', 'locality_id', 'price_minor', 'currency', 'condition', 'refurbishment_details', 'is_negotiable', 'created_at'];

    /** Mantiene importes enteros, condición declarada y fecha de creación fija. */
    protected function casts(): array
    {
        return ['price_minor' => 'integer', 'condition' => ProductCondition::class, 'is_negotiable' => 'boolean', 'created_at' => UtcDateTime::class];
    }

    /** Rechaza reescrituras accidentales; una corrección debe crear otra revisión. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las revisiones de anuncios son inmutables.'));
    }

    /** Oferta a la que pertenece la instantánea. */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** Clasificación desde la que se obtiene la categoría, sin duplicar datos contradictorios. */
    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    /** Municipio/TIOC seleccionado dentro de su departamento. */
    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    /** Fotografías ordenadas de esta versión; la primera se utiliza como portada. */
    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class, 'revision_id')->orderBy('position');
    }
}
