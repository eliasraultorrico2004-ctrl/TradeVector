<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Relación privada de comprador y vendedor sobre un anuncio, sin acceso implícito por rol. */
class Conversation extends Model
{
    public $timestamps = false;

    protected $fillable = ['public_id', 'listing_id', 'seller_id', 'buyer_id', 'listing_title_snapshot', 'last_message_id', 'started_at', 'last_message_at', 'first_seller_reply_at', 'restricted_at', 'restricted_by', 'restricted_report_id', 'restriction_reason'];

    protected $hidden = ['restriction_reason'];

    /** Los instantes son UTC y los identificadores de cuentas se comparan como enteros. */
    protected function casts(): array
    {
        return ['buyer_id' => 'integer', 'seller_id' => 'integer', 'last_message_id' => 'integer', 'restriction_reason' => 'encrypted', 'started_at' => UtcDateTime::class, 'last_message_at' => UtcDateTime::class, 'first_seller_reply_at' => UtcDateTime::class, 'restricted_at' => UtcDateTime::class];
    }

    /** UUID para navegación; la policy sigue siendo obligatoria en cada acceso. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Limita la bandeja en SQL antes de cargar cualquier dato de mensajes. */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where(fn (Builder $identities) => $identities->where('buyer_id', $userId)->orWhere('seller_id', $userId))
            ->whereHas('participants', fn (Builder $participants) => $participants->where('user_id', $userId));
    }

    /** Comprueba identidad estable y pertenencia persistida; ni administración evita esta condición. */
    public function hasParticipant(User $user): bool
    {
        return in_array($user->id, [$this->buyer_id, $this->seller_id], true) && $this->participants()->where('user_id', $user->id)->exists();
    }

    /** Deriva el interlocutor exclusivamente de la conversación autorizada. */
    public function otherUserId(User $user): int
    {
        abort_unless(in_array($user->id, [$this->buyer_id, $this->seller_id], true), 404);

        return $this->buyer_id === $user->id ? $this->seller_id : $this->buyer_id;
    }

    /** Anuncio actual: solo usar disponibilidad, nunca versiones ocultas como nuevo contexto privado. */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** Cuentas vinculadas de forma estable por el flujo transaccional. */
    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /** Historial inmutable; las consultas se autorizan antes de ejecutarse. */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** Último mensaje para una bandeja ya filtrada por pertenencia. */
    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'last_message_id');
    }
}
