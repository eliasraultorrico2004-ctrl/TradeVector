<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Categoría confirmada; deshabilitarla no borra ofertas ni historial. */
class Category extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'is_active', 'position'];

    /** Convierte exclusivamente los campos tipados del registro persistido. */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Subcategorías ordenadas que conservan su pertenencia estable. */
    public function subcategories(): HasMany
    {
        return $this->hasMany(Subcategory::class)->orderBy('position');
    }
}
