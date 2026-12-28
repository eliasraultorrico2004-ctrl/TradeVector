<?php

namespace App\Enums;

/** Clasificación declarada del vendedor; no equivale a una verificación de identidad. */
enum SellerType: string
{
    case Individual = 'individual';
    case Business = 'business';

    /** Devuelve el nombre público en español para formularios y vistas. */
    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Particular',
            self::Business => 'Empresa',
        };
    }
}
