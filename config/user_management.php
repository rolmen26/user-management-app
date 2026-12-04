<?php

/*
|--------------------------------------------------------------------------
| User Management
|--------------------------------------------------------------------------
|
| Fuente única de verdad para los parámetros de negocio del módulo.
|
*/

return [

    // Dominio de los correos generados.
    'email_domain' => env('USER_MANAGEMENT_EMAIL_DOMAIN', 'mail.com'),

    // Intentos fallidos consecutivos que bloquean la cuenta.
    'max_failed_attempts' => (int) env('USER_MANAGEMENT_MAX_FAILED_ATTEMPTS', 3),

    'session' => [
        // Minutos de inactividad tras los cuales la sesión expira.
        'idle_minutes' => (int) env('USER_MANAGEMENT_SESSION_IDLE_MINUTES', 30),
        // Duración máxima absoluta de una sesión, aunque tenga actividad.
        'absolute_minutes' => (int) env('USER_MANAGEMENT_SESSION_ABSOLUTE_MINUTES', 480),
        // Segundos mínimos entre actualizaciones de la última actividad.
        'touch_interval_seconds' => 60,
    ],

    'password_reset' => [
        // Vigencia del token de recuperación de contraseña.
        'ttl_minutes' => (int) env('USER_MANAGEMENT_PASSWORD_RESET_TTL_MINUTES', 30),
    ],

    // Zona horaria para agrupar indicadores por día en el dashboard.
    'report_timezone' => env('USER_MANAGEMENT_REPORT_TIMEZONE', 'America/Guayaquil'),

    // URL del frontend usada en el enlace del correo de recuperación.
    'frontend_url' => env('APP_URL', 'http://localhost:8000'),

];
