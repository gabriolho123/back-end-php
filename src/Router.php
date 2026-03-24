<?php

declare(strict_types=1);

namespace App;
git push -u origin main
/**
 * Router simples para API REST
 * Mapeia método HTTP + path para controllers
 */
class Router
{
    /** @var array<string, callable> */
    private array $routes = [];

    public function get(string $path, callable $handler): self
    {
        $this->addRoute('GET', $path, $handler);
        return $this;
    }

    public function post(string $path, callable $handler): self
    {
        $this->addRoute('POST', $path, $handler);
        return $this;
    }

    public function put(string $path, callable $handler): self
    {
        $this->addRoute('PUT', $path, $handler);
        return $this;
    }

    public function patch(string $path, callable $handler): self
    {
        $this->addRoute('PATCH', $path, $handler);
        return $this;
    }

    public function delete(string $path, callable $handler): self
    {
        $this->addRoute('DELETE', $path, $handler);
        return $this;
    }

    private function addRoute(string $method, string $path, callable $handler): void
    {
        $key = $method . ' ' . $path;
        $this->routes[$key] = $handler;
    }

    /**
     * Registra recurso RESTful completo (CRUD)
     * Gera: GET /, POST /, GET /{id}, PUT /{id}, PATCH /{id}, DELETE /{id}
     */
    public function resource(string $path, object $controller): self
    {
        $path = rtrim($path, '/');
        $param = $this->extractParamName($path);

        $this->get($path, fn ($params) => $controller->index());
        $this->post($path, fn ($params) => $controller->store());
        $this->get($path . '/{' . $param . '}', fn ($params) => $controller->show($params[$param]));
        $this->put($path . '/{' . $param . '}', fn ($params) => $controller->update($params[$param]));
        $this->patch($path . '/{' . $param . '}', fn ($params) => $controller->update($params[$param]));
        $this->delete($path . '/{' . $param . '}', fn ($params) => $controller->destroy($params[$param]));

        return $this;
    }

    private function extractParamName(string $path): string
    {
        return match (true) {
            str_contains($path, 'racas') => 'raca',
            str_contains($path, 'clientes') => 'cliente',
            str_contains($path, 'animais') => 'animal',
            str_contains($path, 'servicos') => 'servico',
            str_contains($path, 'agendamentos') => 'agendamento',
            default => 'id',
        };
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as $routeKey => $handler) {
            [$routeMethod, $routePath] = explode(' ', $routeKey, 2);
            $params = $this->match($routePath, $uri);

            if ($method === $routeMethod && $params !== null) {
                $handler($params);
                return;
            }
        }

        http_response_code(404);
        echo json_encode(['erro' => 'Rota não encontrada']);
    }

    private function match(string $routePath, string $uri): ?array
    {
        $routeParts = explode('/', trim($routePath, '/'));
        $uriParts = explode('/', trim($uri, '/'));

        if (count($routeParts) !== count($uriParts)) {
            return null;
        }

        $params = [];
        foreach ($routeParts as $i => $part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $paramName = trim($part, '{}');
                $params[$paramName] = $uriParts[$i];
            } elseif ($part !== $uriParts[$i]) {
                return null;
            }
        }

        return $params;
    }
}
