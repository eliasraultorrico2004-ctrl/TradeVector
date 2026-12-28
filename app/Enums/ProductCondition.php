<?php

namespace App\Enums;

/** Condición declarada; reacondicionado requiere categoría admitida y explicación. */
enum ProductCondition: string
{
    case New = 'new';
    case Used = 'used';
    case Refurbished = 'refurbished';

    /** Texto de formulario y ficha; no implica certificación del estado. */
    public function label(): string
    {
        return match ($this) {
            self::New => 'Nuevo', self::Used => 'Usado', self::Refurbished => 'Reacondicionado'
        };
    }
}
