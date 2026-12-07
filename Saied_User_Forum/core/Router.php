<?php
declare(strict_types=1);

namespace Core;

final class Router
{
    public function dispatch(string $route): void
    {
        $route = trim(str_replace('\\', '/', $route), '/');
        $route = preg_replace('/\s+\d+\s*$/', '', $route) ?? $route;
        $route = preg_replace('/\s*\/\s*/', '/', $route) ?? $route;
        $route = preg_replace('/\s+/', '-', $route) ?? $route;
        $route = preg_replace('~/+~', '/', $route) ?? $route;
        $aliases = [
            'home' => 'forum/index',
            'forum' => 'forum/index',
            'admin' => 'admin/dashboard',
            'dashboard' => 'user/dashboard',
        ];
        $route = $aliases[$route] ?? $route;
        $segments = $route === '' ? ['forum', 'index'] : explode('/', $route);
        $controllerName = ucfirst($segments[0]) . 'Controller';
        $method = $segments[1] ?? 'index';
        $param = $segments[2] ?? null;
        $controllerClass = 'Controllers\\' . $controllerName;
        if (!class_exists($controllerClass)) {
            http_response_code(404);
            include dirname(__DIR__) . '/views/errors/404.php';
            return;
        }
        $controller = new $controllerClass();
        if (!method_exists($controller, $method) || !(new \ReflectionMethod($controller, $method))->isPublic()) {
            http_response_code(404);
            include dirname(__DIR__) . '/views/errors/404.php';
            return;
        }
        $param === null ? $controller->$method() : $controller->$method($param);
    }
}
