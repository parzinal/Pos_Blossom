<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

require BASE_PATH . '/bootstrap/app.php';

$router = new App\Core\Router();

require BASE_PATH . '/routes/web.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($uriPath) ? $uriPath : '/';

// Support subfolder installs like /POS by stripping the script directory.
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

if ($basePath !== '' && $basePath !== '/' && str_starts_with($path, $basePath)) {
	$path = substr($path, strlen($basePath));
	$path = $path === '' ? '/' : $path;
}

if (str_starts_with($path, '/index.php')) {
	$path = substr($path, strlen('/index.php'));
	$path = $path === '' ? '/' : $path;
}

$response = $router->dispatch($method, $path);
$response->send();
