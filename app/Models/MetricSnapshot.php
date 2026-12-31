<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Captura agregada sin identidades o textos privados para conservar el informe semanal. */
class MetricSnapshot extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** El documento incluye versión de cálculo, límites temporales y calendario utilizado. */
    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => UtcDateTime::class];
    }

    /** Una nueva medición crea otra captura en vez de mejorar retrospectivamente la anterior. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las capturas de métricas son inmutables.'));
    }
}
