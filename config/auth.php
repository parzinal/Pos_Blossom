<?php
declare(strict_types=1);

return [
    'session_name' => env('SESSION_NAME', 'pos_session'),
    'session_lifetime' => (int) env('SESSION_LIFETIME', 1800),
    'session_regenerate_interval' => (int) env('SESSION_REGENERATE_INTERVAL', 300),
    'cookie_secure' => (bool) env('SESSION_COOKIE_SECURE', false),
    'cookie_samesite' => env('SESSION_COOKIE_SAMESITE', 'Lax'),
];
