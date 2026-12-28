<?php

namespace App\Enums;

/** Estados de RP-10; vendido es terminal y nunca equivale a una compraventa verificada. */
enum ListingStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending_review';
    case Published = 'published';
    case Paused = 'paused';
    case Rejected = 'rejected';
    case Sold = 'sold';
    case Removed = 'removed';

    /** Etiqueta pública del estado, independiente del código persistido. */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador', self::Pending => 'En revisión', self::Published => 'Publicado',
            self::Paused => 'Pausado', self::Rejected => 'Rechazado', self::Sold => 'Vendido', self::Removed => 'Retirado por moderación',
        };
    }

    /** Estados que consumen el cupo confirmado de veinte ofertas por cuenta. */
    public static function activeValues(): array
    {
        return [self::Pending->value, self::Published->value, self::Paused->value];
    }
}
