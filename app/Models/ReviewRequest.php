<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Solicitud que conserva el envío exacto, incluso después de retirarlo o decidirlo. */
class ReviewRequest extends Model
{
    /** Presenta el resultado en español sin exponer los códigos internos como etiquetas del producto. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pendiente', 'approved' => 'Aprobada', 'rejected' => 'Rechazada', 'withdrawn' => 'Retirada por el propietario', 'cancelled' => 'Cancelada por moderación', default => 'No disponible'
        };
    }

    public $timestamps = false;

    protected $fillable = ['listing_id', 'revision_id', 'requested_by', 'status', 'submitted_at', 'first_decision_at', 'decided_by', 'reason_code', 'reason_text'];

    /** Convierte exclusivamente los campos tipados del registro persistido. */
    protected function casts(): array
    {
        return ['submitted_at' => UtcDateTime::class, 'first_decision_at' => UtcDateTime::class];
    }

    /** Oferta estable cuyo estado debe bloquearse junto con la solicitud al decidir. */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** Instantánea enviada; nunca sustituirla por una edición posterior. */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(ListingRevision::class, 'revision_id');
    }
}
