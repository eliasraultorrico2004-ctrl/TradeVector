<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Motivo cifrado de una incidencia o pausa; la auditoría compartida solo conserva referencias. */
class OperationAction extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['note'];

    /** Separa tiempo persistido UTC y representación local. */
    protected function casts(): array
    {
        return ['note' => 'encrypted', 'context' => 'array', 'occurred_at' => UtcDateTime::class];
    }

    /** Mantiene actuaciones acumulativas, incluso cuando se reabre una incidencia. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las actuaciones operativas son inmutables.'));
        static::deleting(fn () => throw new \LogicException('Las actuaciones operativas no se eliminan directamente.'));
    }
}
