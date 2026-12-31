<?php

namespace App\Models;

use App\Support\UtcDateTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Registro interno de incidencia conocida; contener no equivale a corregir definitivamente. */
class OperationalIncident extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['title'];

    /** Protege títulos potencialmente sensibles y conserva control de versión. */
    protected function casts(): array
    {
        return ['title' => 'encrypted', 'version' => 'integer', 'created_at' => UtcDateTime::class, 'updated_at' => UtcDateTime::class];
    }

    /** Referencia externa al ID secuencial, sin sustituir permiso y 2FA. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Historial íntegro de apertura, contención, resolución y reapertura. */
    public function actions(): HasMany
    {
        return $this->hasMany(OperationAction::class)->orderBy('id');
    }
}
