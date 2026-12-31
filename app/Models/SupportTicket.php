<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Expediente de soporte por credencial propia; no acredita identidad ni da acceso a cuentas. */
class SupportTicket extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['access_hash', 'subject', 'body'];

    /** Los textos sensibles se cifran; nunca buscar por contenido descifrado en un listado global. */
    protected function casts(): array
    {
        return ['subject' => 'encrypted', 'body' => 'encrypted', 'assigned_to' => 'integer', 'version' => 'integer', 'created_at' => UtcDateTime::class, 'updated_at' => UtcDateTime::class];
    }

    /** UUID de referencia, insuficiente para consultar el expediente sin autorización de sesión. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Estado comprensible sin revelar datos internos o la identidad del agente. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'new' => 'Recibido', 'assigned' => 'En atención', 'waiting' => 'Esperando tu respuesta', 'resolved' => 'Cerrado', default => 'No disponible'
        };
    }

    /** Entradas cronológicas; el controlador público filtra visibilidad antes de cargar cuerpos. */
    public function entries(): HasMany
    {
        return $this->hasMany(SupportEntry::class)->orderBy('id');
    }
}
