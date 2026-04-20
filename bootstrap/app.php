<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

require_once BASE_PATH . '/app/Support/helpers.php';

App\Support\Env::load(BASE_PATH . '/.env');

date_default_timezone_set((string) config('app.timezone', 'Asia/Manila'));

$sessionName = (string) config('auth.session_name', 'pos_session');
$sessionLifetime = (int) config('auth.session_lifetime', 1800);
$cookieSecure = (bool) config('auth.cookie_secure', false);
$cookieSameSite = (string) config('auth.cookie_samesite', 'Lax');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $cookieSecure,
        'httponly' => true,
        'samesite' => $cookieSameSite,
    ]);
    session_start();
}

App\Support\Auth::enforceSessionSecurity();
App\Core\Csrf::token();
