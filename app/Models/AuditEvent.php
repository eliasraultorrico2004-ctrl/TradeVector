<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Registro mínimo de actuaciones sensibles; no contiene contraseñas, códigos o conversaciones. */
class AuditEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['actor_id', 'action', 'resource_type', 'resource_id', 'metadata', 'occurred_at'];

    /** Convierte metadatos y fecha manteniendo los secretos fuera de la auditoría. */
    protected function casts(): array
    {
        return ['metadata' => 'array', 'occurred_at' => 'datetime'];
    }
}
