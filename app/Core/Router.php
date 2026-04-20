<?php
declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;

final class Router
{
    private array $routes = [
        'GET' => [],
        'POST' => [],
    ];

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, callable|array $handler, array $middleware = []): void
    {
        $normalizedPath = $this->normalizePath($path);
        $this->routes[$method][$normalizedPath] = [
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $path): Response
    {
        $httpMethod = strtoupper($method);
        $normalizedPath = $this->normalizePath($path);

        $route = $this->routes[$httpMethod][$normalizedPath] ?? null;
        if ($route === null) {
            return new Response('404 Not Found', 404);
        }

        $request = new Request($httpMethod, $normalizedPath, $_GET, $_POST, $_SERVER);

        foreach ($route['middleware'] as $definition) {
            $middleware = $this->resolveMiddleware($definition);
            if (!method_exists($middleware, 'handle')) {
                throw new RuntimeException('Middleware must define a handle method.');
            }

            $result = $middleware->handle($request);
            if ($result instanceof Response) {
                return $result;
            }

            if ($result === false) {
                return new Response('403 Forbidden', 403);
            }
        }

        $result = $this->runHandler($route['handler'], $request);

        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json($result);
        }

        if (is_string($result)) {
            return new Response($result);
        }

        if (is_scalar($result)) {
            return new Response((string) $result);
        }

        return new Response('');
    }

    private function resolveMiddleware(string|array $definition): object
    {
        if (is_string($definition)) {
            return new $definition();
        }

        $class = $definition[0] ?? null;
        $params = $definition[1] ?? [];

        if (!is_string($class)) {
            throw new InvalidArgumentException('Invalid middleware definition.');
        }

        if (!is_array($params)) {
            $params = [$params];
        }

        return new $class(...$params);
    }

    private function runHandler(callable|array $handler, Request $request): mixed
    {
        if (is_callable($handler)) {
            return $handler($request);
        }

        [$class, $method] = $handler;
        if (!class_exists($class)) {
            throw new RuntimeException('Handler class does not exist: ' . $class);
        }

        $controller = new $class();
        if (!method_exists($controller, $method)) {
            throw new RuntimeException('Handler method does not exist: ' . $class . '::' . $method);
        }

        return $controller->{$method}($request);
    }

    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '//' ? '/' : $trimmed;
    }
}
