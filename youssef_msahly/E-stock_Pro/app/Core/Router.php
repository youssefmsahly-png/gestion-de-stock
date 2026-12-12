<?php

class Router
{
    private array $routes = [];

    public function add(string $route, string $controller, string $method): void
    {
        $this->routes[$route] = [$controller, $method];
    }

    public function dispatch(string $route): void
    {
        $route = trim($route, '/');
        if ($route === '') {
            $route = 'produit/index';
        }

        if (array_key_exists($route, $this->routes)) {
            [$controllerName, $methodName] = $this->routes[$route];
            if (class_exists($controllerName)) {
                $controller = new $controllerName();
                if (method_exists($controller, $methodName)) {
                    $controller->$methodName();
                    return;
                }
            }
        }

        http_response_code(404);
        echo "<h1>404 - Page introuvable</h1>";
    }
}
