<?php
declare(strict_types=1);

use App\Core\Response;
use App\Core\View;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        if (!is_string($value)) {
            return $value;
        }

        $normalized = strtolower(trim($value));

        return match ($normalized) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);

        if ($path === '') {
            return $base;
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $configs = [];

        $segments = explode('.', $key);
        $file = array_shift($segments);

        if ($file === null || $file === '') {
            return $default;
        }

        if (!array_key_exists($file, $configs)) {
            $configPath = base_path('config/' . $file . '.php');
            $configs[$file] = is_file($configPath) ? require $configPath : [];
        }

        $value = $configs[$file];
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('script_base_path')) {
    function script_base_path(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = str_replace('\\', '/', dirname($scriptName));

        if ($dir === '/' || $dir === '.' || $dir === '') {
            return '';
        }

        return rtrim($dir, '/');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = trim((string) config('app.url', ''));
        $path = ltrim($path, '/');

        if ($base !== '') {
            $base = rtrim($base, '/');
            return $path === '' ? $base : $base . '/' . $path;
        }

        $basePath = script_base_path();
        if ($path === '') {
            return $basePath === '' ? '/' : $basePath . '/';
        }

        return ($basePath === '' ? '' : $basePath) . '/' . $path;
    }
}

if (!function_exists('current_route_path')) {
    function current_route_path(): string
    {
        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = is_string($uriPath) ? $uriPath : '/';

        $basePath = script_base_path();
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
            $path = $path === '' ? '/' : $path;
        }

        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
            $path = $path === '' ? '/' : $path;
        }

        return $path;
    }
}

if (!function_exists('navigation_groups_for_role')) {
    function navigation_groups_for_role(?string $role): array
    {
        return match ($role) {
            'admin' => [
                [
                    'title' => 'Overview',
                    'links' => [
                        ['href' => '/admin/dashboard', 'label' => 'Dashboard', 'icon' => 'bi bi-speedometer2'],
                    ],
                ],
                [
                    'title' => 'Team',
                    'links' => [
                        ['href' => '/admin/staff', 'label' => 'Staff Accounts', 'icon' => 'bi bi-person-badge'],
                    ],
                ],
                [
                    'title' => 'Catalog',
                    'links' => [
                        ['href' => '/admin/inventory', 'label' => 'Inventory', 'icon' => 'bi bi-clipboard-data'],
                        ['href' => '/admin/products/create', 'label' => 'Create Product', 'icon' => 'bi bi-plus-square'],
                        ['href' => '/admin/products/manage', 'label' => 'Manage Products', 'icon' => 'bi bi-box-seam'],
                        ['href' => '/admin/qr', 'label' => 'QR Ordering', 'icon' => 'bi bi-qr-code-scan'],
                        ['href' => '/admin/ingredients', 'label' => 'Ingredients', 'icon' => 'bi bi-basket2'],
                        ['href' => '/admin/ingredients/assign', 'label' => 'Assign Ingredients', 'icon' => 'bi bi-diagram-3'],
                        ['href' => '/admin/categories', 'label' => 'Categories', 'icon' => 'bi bi-tags'],
                    ],
                ],
            ],
            'staff' => [
                [
                    'title' => 'Point Of Sale',
                    'links' => [
                        ['href' => '/staff/dashboard', 'label' => 'Dashboard', 'icon' => 'bi bi-cash-stack'],
                        ['href' => '/staff/pos', 'label' => 'POS', 'icon' => 'bi bi-cart3'],
                        ['href' => '/staff/orders', 'label' => 'Orders', 'icon' => 'bi bi-list-check'],
                        ['href' => '/staff/inventory', 'label' => 'Inventory', 'icon' => 'bi bi-box-seam'],
                        ['href' => '/staff/transactions', 'label' => 'Transactions', 'icon' => 'bi bi-receipt'],
                    ],
                ],
            ],
            default => [],
        };
    }
}

if (!function_exists('navigation_links_for_role')) {
    function navigation_links_for_role(?string $role): array
    {
        $groups = navigation_groups_for_role($role);
        $links = [];

        foreach ($groups as $group) {
            $groupLinks = $group['links'] ?? [];
            if (!is_array($groupLinks)) {
                continue;
            }

            foreach ($groupLinks as $link) {
                if (is_array($link)) {
                    $links[] = $link;
                }
            }
        }

        return $links;
    }
}

if (!function_exists('is_nav_active')) {
    function is_nav_active(string $currentPath, string $href): bool
    {
        if ($currentPath === $href) {
            return true;
        }

        return $href !== '/' && str_starts_with($currentPath, $href . '/');
    }
}

if (!function_exists('view')) {
    function view(string $template, array $data = []): Response
    {
        return View::make($template, $data);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): Response
    {
        $location = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : url($path);

        return Response::redirect($location);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $token = App\Core\Csrf::token();
        return '<input type="hidden" name="_token" value="' . e($token) . '">';
    }
}

if (!function_exists('flash')) {
    function flash(string $key, ?string $value = null): ?string
    {
        if (func_num_args() === 2) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }

        $message = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return is_string($message) ? $message : null;
    }
}
