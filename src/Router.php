<?php

namespace App;

class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, callable|array $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler
        ];
    }

    public function dispatch(string $requestMethod, string $requestUri): void
    {
        $path = parse_url($requestUri, PHP_URL_PATH) ?? '/';
        
        // Remove trailing slash if not root
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        $matchedPath = false;

        foreach ($this->routes as $route) {
            if ($route['path'] === $path) {
                $matchedPath = true;

                if ($route['method'] === $requestMethod) {
                    $this->executeHandler($route['handler']);
                    return;
                }
            }
        }

        if ($matchedPath) {
            $this->sendJson(['error' => 'Method Not Allowed'], 405);
            return;
        }

        $this->sendJson(['error' => 'Route Not Found'], 404);
    }

    private function executeHandler(callable|array $handler): void
    {
        if (is_callable($handler)) {
            call_user_func($handler);
            return;
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = is_string($class) ? new $class() : $class;
            call_user_func([$controller, $method]);
            return;
        }

        $this->sendJson(['error' => 'Invalid handler'], 500);
    }

    public static bool $testingMode = false;

    public static function sendJson(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        
        if (!self::$testingMode && !defined('PHPUNIT_RUNNING')) {
            exit;
        }
    }
}
