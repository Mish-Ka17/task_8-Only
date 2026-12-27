<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    //Регистрация GET-маршрута
    public function get(string $uri, callable $callback): void
    {
        $this->addRoute('GET', $uri, $callback);
    }

    // Регистрация POST-маршрута
    public function post(string $uri, callable $callback): void
    {
        $this->addRoute('POST', $uri, $callback);
    }

    //Добавление маршрута
    private function addRoute(
        string $method,
        string $uri,
        callable $callback
    ): void {
        $uri = $this->normalizeUri($uri);

        $this->routes[$method][$uri] = $callback;
    }

    //Обработка текущего запроса
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $uri = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        );

        $uri = $this->normalizeUri($uri ?: '/');

        $callback = $this->routes[$method][$uri] ?? null;

        if ($callback === null) {
            http_response_code(404);

            echo '404 — Страница не найдена';

            return;
        }

        call_user_func($callback);
    }

    //нормализация URL
    private function normalizeUri(string $uri): string
    {
        $uri = '/' . trim($uri, '/');

        return $uri === '/' ? '/' : rtrim($uri, '/');
    }
}
