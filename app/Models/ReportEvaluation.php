<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Primera evaluación explícita de prioridad, independiente de la asignación y del cierre del caso. */
class ReportEvaluation extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** El instante no depende de la zona horaria de presentación. */
    protected function casts(): array
    {
        return ['evaluated_at' => UtcDateTime::class];
    }

    /** Se conserva el primer triaje para que una corrección posterior no mejore artificialmente el plazo. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('La primera evaluación no se reescribe.'));
    }
}
