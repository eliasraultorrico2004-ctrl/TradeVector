<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Departamento de Bolivia para filtrar ubicaciones sin publicar domicilios. */
class Department extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'is_active'];

    /** Convierte exclusivamente los campos tipados del registro persistido. */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Unidades municipales y TIOC de la fuente nacional versionada. */
    public function localities(): HasMany
    {
        return $this->hasMany(Locality::class)->orderBy('name');
    }
}
