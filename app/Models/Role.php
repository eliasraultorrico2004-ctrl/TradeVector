<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Rol interno estable; sus permisos se definen en config/tradevector.php. */
class Role extends Model
{
    protected $fillable = ['code', 'name'];

    /**
     * Cuentas asignadas al rol, sin otorgar acceso a recursos de terceros.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')->withTimestamps();
    }
}
