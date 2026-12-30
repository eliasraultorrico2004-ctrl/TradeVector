<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Actuación interna inmutable; no se copia el cuerpo de mensajes a la auditoría. */
class ReportAction extends Model
{
    public $timestamps = false;

    protected $fillable = ['report_id', 'actor_id', 'action', 'from_status', 'to_status', 'note', 'occurred_at'];

    /** Convierte fechas del dominio y cursores sin aceptar contenido como configuración. */
    protected function casts(): array
    {
        return ['note' => 'encrypted', 'occurred_at' => UtcDateTime::class];
    }

    /** El historial se amplía mediante nuevas actuaciones, sin sobrescribir decisiones. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las actuaciones sobre reportes son inmutables.'));
    }
}
