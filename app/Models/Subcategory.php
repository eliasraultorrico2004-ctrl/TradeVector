<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Segundo nivel del catálogo; su código confirmado no cambia al corregir una etiqueta. */
class Subcategory extends Model
{
    public $timestamps = false;

    protected $fillable = ['category_id', 'code', 'name', 'is_active', 'position'];

    /** Convierte exclusivamente los campos tipados del registro persistido. */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Categoría a la que pertenece; la revisión solo almacena la subcategoría. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
