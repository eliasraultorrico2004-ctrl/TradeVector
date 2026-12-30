<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mensaje de texto inmutable; su identificador de envío permite reintentos sin duplicar. */
class Message extends Model
{
    public $timestamps = false;

    protected $fillable = ['public_id', 'conversation_id', 'sender_id', 'client_message_id', 'body', 'sent_at'];

    /** Convierte fechas del dominio y cursores sin aceptar contenido como configuración. */
    protected function casts(): array
    {
        return ['body' => 'encrypted', 'sent_at' => UtcDateTime::class];
    }

    protected $hidden = ['body'];

    /** Contexto privado; conocer el mensaje no concede acceso a su conversación. */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** No hay edición ni borrado de mensajes en el piloto. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Los mensajes no se pueden reescribir.'));
        static::deleting(fn () => throw new \LogicException('El borrado de mensajes requiere una política de conservación.'));
    }
}
