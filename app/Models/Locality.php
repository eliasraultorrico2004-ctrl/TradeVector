<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ubicación pública aproximada representada por municipio/TIOC, no por dirección ni coordenadas. */
class Locality extends Model
{
    public $timestamps = false;

    protected $fillable = ['department_id', 'code', 'name', 'is_active'];

    /** Convierte exclusivamente los campos tipados del registro persistido. */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Departamento comprobado al guardar y consultar una ubicación. */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
