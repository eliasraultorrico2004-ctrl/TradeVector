<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Respuesta o nota acumulativa; una nota interna jamás se entrega al portador del ticket. */
class SupportEntry extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['body', 'actor_id'];

    /** Cifra contenido y normaliza fecha para representar en Bolivia. */
    protected function casts(): array
    {
        return ['body' => 'encrypted', 'created_at' => UtcDateTime::class];
    }

    /** La corrección se añade, sin alterar respuestas anteriores. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las entradas de soporte son inmutables.'));
        static::deleting(fn () => throw new \LogicException('Las entradas de soporte no se eliminan directamente.'));
    }
}
