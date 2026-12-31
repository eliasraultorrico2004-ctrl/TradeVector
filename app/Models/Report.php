<?php

namespace App\Models;

use App\Enums\ReportReason;
use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Caso privado sobre un solo objetivo; evidencia por referencia en vez de copiar conversaciones. */
class Report extends Model
{
    public $timestamps = false;

    protected $fillable = ['public_id', 'reporter_id', 'subject_user_id', 'message_id', 'listing_id', 'listing_revision_id', 'target_type', 'reason_code', 'details', 'status', 'assigned_to', 'created_at', 'assigned_at', 'resolved_at'];

    protected $hidden = ['details', 'reporter_id'];

    /** Normaliza fechas, motivo e identidad asignada para comprobar autorización de evidencia. */
    protected function casts(): array
    {
        return ['details' => 'encrypted', 'reason_code' => ReportReason::class, 'assigned_to' => 'integer', 'created_at' => UtcDateTime::class, 'assigned_at' => UtcDateTime::class, 'resolved_at' => UtcDateTime::class];
    }

    /** La URL de seguimiento no expone IDs secuenciales; conocerla no concede acceso. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Estado comunicado sin revelar notas internas o identidad del revisor. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'new' => 'Recibido', 'assigned' => 'En revisión', 'resolved' => 'Resuelto', 'dismissed' => 'Desestimado', default => 'No disponible'
        };
    }

    /** Mensaje concreto denunciado; no se carga automáticamente el resto de su historial. */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /** Revisión que era pública al denunciar el anuncio, no una edición posterior. */
    public function listingRevision(): BelongsTo
    {
        return $this->belongsTo(ListingRevision::class, 'listing_revision_id');
    }

    /** Registro de actuaciones, independiente del texto de la evidencia. */
    public function actions(): HasMany
    {
        return $this->hasMany(ReportAction::class)->orderBy('id');
    }

    /** Primera evaluación humana con prioridad; asignar por sí solo no satisface OP-06. */
    public function evaluation(): HasOne
    {
        return $this->hasOne(ReportEvaluation::class);
    }
}
