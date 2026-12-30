<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pertenencia estable a una conversación; solo el cursor de lectura puede avanzar. */
class ConversationParticipant extends Model
{
    public $timestamps = false;

    protected $fillable = ['conversation_id', 'user_id', 'participant_role', 'last_read_message_id'];

    /** Convierte fechas del dominio y cursores sin aceptar contenido como configuración. */
    protected function casts(): array
    {
        return ['last_read_message_id' => 'integer'];
    }

    /** Cuenta participante; su correo y nombre privado nunca se proyectan a interlocutores. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Conversación cuyo historial delimita el cursor de lectura. */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** Impide cambiar pertenencias existentes por asignación accidental. */
    protected static function booted(): void
    {
        static::updating(function (self $participant): void {
            if ($participant->isDirty(['conversation_id', 'user_id', 'participant_role'])) {
                throw new \LogicException('La pertenencia a la conversación es inmutable.');
            }
        });
    }
}
