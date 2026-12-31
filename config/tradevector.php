<?php

use App\Enums\Permission;
use App\Enums\StaffRole;

/** Configuración del dominio y horario de atención confirmado; las fechas de apertura siguen pendientes. */
return [
    'currency' => 'BOB',
    'country' => 'BO',
    // Protecciones técnicas iniciales de mensajería; revisar con datos del piloto antes de abrirlo.
    'messaging' => [
        'max_length' => 2000, 'messages_per_minute' => 20, 'conversation_messages_per_minute' => 10,
        'new_conversations_24h' => 20, 'reports_24h' => 5, 'poll_seconds' => 10, 'page_size' => 50,
        'email_notices' => (bool) env('MESSAGE_EMAIL_NOTICES', false), 'notice_max_age_hours' => 24,
    ],
    'listings' => [
        'title_min' => 10, 'title_max' => 100, 'description_min' => 50, 'description_max' => 5000,
        'max_active' => 20, 'max_reviews_24h' => 10, 'min_images' => 1, 'max_images' => 8,
        'image_bytes' => 5 * 1024 * 1024, 'image_pixels' => 20_000_000, 'derived_max_side' => 1600,
        'max_price_minor' => 9_007_199_254_740_991,
        'review_checks' => ['completeness' => 'Datos completos y clasificación correcta', 'price' => 'Precio coherente y oferta concreta', 'images' => 'Fotos fieles, propias o autorizadas y sin contenido prohibido', 'privacy' => 'Sin datos privados ni desvíos de contacto', 'duplicates' => 'Sin duplicados para eludir cupos', 'allowed' => 'Producto y contenido admitidos por RP-02 y RP-07'],
    ],
    // Horario confirmado por el propietario; las fechas y excepciones de apertura siguen pendientes.
    'pilot' => ['weekly_minutes' => 360, 'attention_days' => ['lunes', 'martes', 'miércoles'], 'attention_iso_days' => [1, 2, 3], 'attention_start' => '19:00', 'attention_end' => '21:00', 'timezone' => 'America/La_Paz'],
    'role_permissions' => [
        StaffRole::Moderator->value => [Permission::ReviewListings->value, Permission::ReviewReports->value, Permission::ManageSupport->value],
        StaffRole::Administrator->value => array_column(Permission::cases(), 'value'),
    ],
];
