<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/** Conserva instantes de anuncios en UTC aunque la aplicación de cuentas use la zona de Bolivia. */
class UtcDateTime implements CastsAttributes
{
    /** Interpreta fechas sin zona de SQLite como UTC, sin desplazar ventanas móviles ni decisiones. */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value, 'UTC')->utc();
    }

    /** Guarda una representación UTC compatible con SQLite y PostgreSQL. */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value, 'UTC')->utc()->format('Y-m-d H:i:s');
    }
}
