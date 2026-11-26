<?php

/**
 * Datos del negocio. Se completan en el archivo .env (ver «Configuración pendiente» en el README).
 * WhatsApp, correo, horario, zonas y redes también se editan desde el panel y eso tiene prioridad (App\Support\BusinessInfo).
 * Si un dato está vacío, la web oculta el botón correspondiente en vez de mostrar uno que no funciona.
 */
return [
    'name' => env('IRS_BUSINESS_NAME', 'IR Soluciones'),
    'tagline' => env('IRS_TAGLINE', 'Personas · Procesos · Resultados'),
    'whatsapp' => env('IRS_WHATSAPP'),
    'whatsapp_message' => env('IRS_WHATSAPP_MESSAGE', 'Hola, tengo una consulta.'),
    // Botón flotante de WhatsApp en la web pública.
    'whatsapp_button' => (bool) env('IRS_WHATSAPP_BUTTON', true),
    'email' => env('IRS_EMAIL'),
    'coverage' => env('IRS_COVERAGE'),
    'hours' => env('IRS_HOURS'),
    'notify_email' => env('IRS_NOTIFY_EMAIL'),
    'legal_reviewed' => (bool) env('IRS_LEGAL_REVIEWED', false),
    'quote_validity_days' => env('IRS_QUOTE_VALIDITY_DAYS') ? (int) env('IRS_QUOTE_VALIDITY_DAYS') : null,
    'ga4_id' => env('IRS_GA4_ID'),
    'meta_pixel_id' => env('IRS_META_PIXEL_ID'),
    // Perfiles oficiales (Instagram, Facebook, Google Business…) separados por coma. Ayudan a Google y a los asistentes de IA a reconocer la marca.
    // Redes que se muestran en el pie y en Ayuda ({red: url}). Se cargan desde el panel.
    'socials' => [],
    'same_as' => array_values(array_filter(array_map('trim', explode(',', (string) env('IRS_SAME_AS', ''))))),
    // Segundo factor obligatorio para Administración (se desactiva solo en los tests).
    'require_admin_mfa' => (bool) env('IRS_REQUIRE_ADMIN_MFA', true),

    'max_photos' => 5,
    'max_photo_kb' => 8192,
];
