<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Bloqueo dirigido: cualquiera de las dos direcciones impide enviar, sin borrar historial. */
class UserBlock extends Model
{
    public $timestamps = false;

    protected $fillable = ['blocker_id', 'blocked_id', 'created_at'];

    /** Convierte fechas del dominio y cursores sin aceptar contenido como configuración. */
    protected function casts(): array
    {
        return ['created_at' => UtcDateTime::class];
    }

    /** Consulta agrupada reutilizada por contacto, envío, interfaz y avisos. */
    public function scopeBetween(Builder $query, int $first, int $second): Builder
    {
        return $query->where(fn (Builder $pairs) => $pairs->where(fn (Builder $q) => $q->where('blocker_id', $first)->where('blocked_id', $second))
            ->orWhere(fn (Builder $q) => $q->where('blocker_id', $second)->where('blocked_id', $first)));
    }
}
