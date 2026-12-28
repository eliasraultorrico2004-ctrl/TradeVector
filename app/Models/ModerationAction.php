<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;

/** Decisión histórica con responsable y motivo; una corrección crea otra actuación. */
class ModerationAction extends Model
{
    /** Etiqueta del historial, separada del identificador estable usado por auditoría. */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'approve' => 'Aprobación', 'reject' => 'Rechazo', 'remove' => 'Retirada', 'reopen' => 'Admisión de revisión', default => 'Actuación registrada'
        };
    }

    public $timestamps = false;

    protected $fillable = ['actor_id', 'listing_id', 'review_request_id', 'action', 'from_status', 'to_status', 'reason_code', 'reason_text', 'occurred_at'];

    /** Convierte exclusivamente los campos tipados del registro persistido. */
    protected function casts(): array
    {
        return ['occurred_at' => UtcDateTime::class];
    }

    /** Bloquea reescrituras accidentales del historial a través de Eloquent. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Las actuaciones de moderación son inmutables.'));
    }
}
