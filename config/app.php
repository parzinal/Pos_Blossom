<?php
declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Big Blossom Pos'),
    'env' => env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', true),
    'url' => env('APP_URL', ''),
    'timezone' => env('APP_TIMEZONE', 'Asia/Manila'),
    'thermal_printer_name' => env('THERMAL_PRINTER_NAME', 'XP-58 (copy 2)'),
    'qz_tray_enabled' => (bool) env('QZ_TRAY_ENABLED', true),
    'qz_tray_script_url' => env('QZ_TRAY_SCRIPT_URL', 'https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.js'),
    'qz_tray_certificate_path' => env('QZ_TRAY_CERTIFICATE_PATH', 'storage/qz/qz-site.crt'),
    'qz_tray_private_key_path' => env('QZ_TRAY_PRIVATE_KEY_PATH', 'storage/qz/qz-site.key'),
    'qz_tray_private_key_passphrase' => env('QZ_TRAY_PRIVATE_KEY_PASSPHRASE', ''),
    'qz_tray_signature_algorithm' => env('QZ_TRAY_SIGNATURE_ALGORITHM', 'SHA512'),
];
