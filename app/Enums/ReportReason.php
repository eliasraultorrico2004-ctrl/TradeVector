<?php

namespace App\Enums;

/** Clasificación inicial de confianza y abuso; el motivo no se publica ni identifica al denunciante. */
enum ReportReason: string
{
    case Spam = 'spam';
    case Scam = 'scam';
    case Harassment = 'harassment';
    case PrivateData = 'private_data';
    case Excluded = 'excluded_product';
    case Other = 'other';

    /** Etiqueta común entre formulario, seguimiento y revisión limitada del caso. */
    public function label(): string
    {
        return match ($this) {
            self::Spam => 'Spam o contacto no solicitado', self::Scam => 'Posible fraude', self::Harassment => 'Acoso o contenido abusivo', self::PrivateData => 'Datos privados expuestos', self::Excluded => 'Producto o contenido excluido', self::Other => 'Otro motivo'
        };
    }
}
