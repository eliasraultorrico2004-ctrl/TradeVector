<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Medida de cuenta inmutable; el motivo privado no se copia a auditoría ni serialización general. */
class AccountAction extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['note'];

    /** Cifra motivos y mantiene instantes explícitos en UTC. */
    protected function casts(): array
    {
        return ['note' => 'encrypted', 'occurred_at' => UtcDateTime::class];
    }

    /** Corregir añade una nueva actuación en vez de reescribir o borrar el historial. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las medidas de cuenta son inmutables.'));
        static::deleting(fn () => throw new \LogicException('Las medidas de cuenta no se eliminan directamente.'));
    }
}
