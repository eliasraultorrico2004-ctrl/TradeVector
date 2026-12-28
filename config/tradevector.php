<?php

use App\Enums\Permission;
use App\Enums\StaffRole;

/** Configuración del dominio; las sesiones concretas del piloto todavía no están programadas. */
return [
    'currency' => 'BOB',
    'country' => 'BO',
    'pilot' => ['weekly_minutes' => 360, 'attention_days' => ['lunes', 'martes', 'miércoles']],
    'role_permissions' => [
        StaffRole::Moderator->value => [Permission::ReviewListings->value, Permission::ReviewReports->value],
        StaffRole::Administrator->value => array_column(Permission::cases(), 'value'),
    ],
];
