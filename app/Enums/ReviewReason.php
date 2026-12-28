<?php

namespace App\Enums;

/** Motivos confirmados de RP-11 para rechazar o retirar ofertas. */
enum ReviewReason: string
{
    case Incomplete = 'incomplete';
    case Classification = 'classification';
    case Price = 'misleading_price';
    case Images = 'invalid_images';
    case Privacy = 'private_data';
    case Duplicate = 'duplicate';
    case Excluded = 'excluded_product';
    case Abuse = 'abusive_content';

    /** Motivo comprensible para que el vendedor pueda corregir cuando proceda. */
    public function label(): string
    {
        return match ($this) {
            self::Incomplete => 'Información incompleta', self::Classification => 'Clasificación incorrecta',
            self::Price => 'Precio engañoso', self::Images => 'Imágenes inválidas', self::Privacy => 'Datos privados',
            self::Duplicate => 'Duplicado', self::Excluded => 'Producto excluido', self::Abuse => 'Contenido abusivo',
        };
    }
}
