<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Identidad estable de la oferta; su contenido vive en revisiones inmutables. */
class Listing extends Model
{
    protected $fillable = ['public_id', 'seller_id', 'creation_key', 'status', 'current_revision_id', 'version', 'published_at', 'closed_at'];

    /** Estado y fechas se interpretan sin aceptar transiciones del formulario. */
    protected function casts(): array
    {
        return ['status' => ListingStatus::class, 'version' => 'integer', 'created_at' => UtcDateTime::class, 'updated_at' => UtcDateTime::class, 'published_at' => UtcDateTime::class, 'closed_at' => UtcDateTime::class];
    }

    /** Los timestamps propios del dominio se generan en UTC. */
    public function freshTimestamp()
    {
        return now('UTC');
    }

    /** Las URL públicas usan UUID; la autorización sigue siendo obligatoria. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Cuenta propietaria estable, con perfil único exigido también por clave foránea. */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** Revisión actual vinculada al mismo anuncio mediante restricción compuesta. */
    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(ListingRevision::class, 'current_revision_id');
    }

    /** Solicitudes históricas; retirarlas no libera el cupo de envíos de las últimas 24 horas. */
    public function reviewRequests(): HasMany
    {
        return $this->hasMany(ReviewRequest::class);
    }

    /** Versiones de contenido; guardar nunca modifica una instantánea anterior. */
    public function revisions(): HasMany
    {
        return $this->hasMany(ListingRevision::class);
    }

    /** Historial de decisiones conservado por oferta, sin reescribir medidas anteriores. */
    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class)->orderByDesc('id');
    }

    /** Última medida para informar al propietario del motivo vigente. */
    public function latestModeration(): HasOne
    {
        return $this->hasOne(ModerationAction::class)->latestOfMany();
    }

    /**
     * Única consulta de visibilidad usada por catálogo, ficha, perfil público e imágenes.
     * La cuenta no operativa oculta inmediatamente sus ofertas aunque no se haya tramitado una retirada.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', ListingStatus::Published->value)
            ->whereHas('seller', fn (Builder $users) => $users->where('status', 'active')->whereNotNull('email_verified_at'))
            ->whereHas('currentRevision.subcategory', fn (Builder $subcategories) => $subcategories->where('is_active', true)
                ->whereHas('category', fn (Builder $categories) => $categories->where('is_active', true)))
            ->whereHas('currentRevision.locality', fn (Builder $localities) => $localities->where('is_active', true)
                ->whereHas('department', fn (Builder $departments) => $departments->where('is_active', true)));
    }
}
