<?php

namespace App\Enums;

/** Roles internos que nunca pueden asignarse mediante registro o perfil público. */
enum StaffRole: string
{
    case Moderator = 'moderator';
    case Administrator = 'administrator';

    /** Etiqueta administrativa del rol, independiente de su código estable. */
    public function label(): string
    {
        return match ($this) {
            self::Moderator => 'Moderación',
            self::Administrator => 'Administración',
        };
    }
}
