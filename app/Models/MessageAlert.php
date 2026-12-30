<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Salida persistida sin texto privado; permite recuperar fallos de cola después del commit. */
class MessageAlert extends Model
{
    public $timestamps = false;

    protected $fillable = ['conversation_id', 'message_id', 'recipient_id', 'created_at', 'queued_at', 'lease_until', 'lease_token', 'sent_at', 'suppressed_at'];

    /** Convierte fechas del dominio y cursores sin aceptar contenido como configuración. */
    protected function casts(): array
    {
        return ['created_at' => UtcDateTime::class, 'queued_at' => UtcDateTime::class, 'lease_until' => UtcDateTime::class, 'sent_at' => UtcDateTime::class, 'suppressed_at' => UtcDateTime::class];
    }

    /** Solo referencia la conversación; los payloads de cola usan el ID del aviso. */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
