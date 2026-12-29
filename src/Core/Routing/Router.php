<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Http\HttpException;

/**
 * Associe une méthode et un chemin HTTP à une route enregistrée.
 */
final class Router
{
    /** @var list<Route> */
    private array $routes;

    /**
     * @param list<Route> $routes
     */
    public function __construct(array $routes)
    {
        usort($routes, static fn (Route $a, Route $b): int => $b->priority <=> $a->priority);
        $this->routes = $routes;
    }

    /**
     * @return array{route: Route, params: array<string, string>}
     */
    public function match(string $method, string $path): array
    {
        $normalizedMethod = strtoupper($method);
        $normalizedPath = $path !== '/' ? rtrim($path, '/') : '/';
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $params = $this->matchPath($route->path, $normalizedPath);
            if ($params === null) {
                continue;
            }
            if (in_array($normalizedMethod, $route->methods, true)) {
                return ['route' => $route, 'params' => $params];
            }
            if ($normalizedMethod === 'HEAD' && in_array('GET', $route->methods, true)) {
                return ['route' => $route, 'params' => $params];
            }
            foreach ($route->methods as $allowed) {
                $allowedMethods[$allowed] = true;
            }
        }

        if ($allowedMethods !== []) {
            $allow = implode(', ', array_keys($allowedMethods));
            throw new HttpException(405, 'Méthode HTTP non autorisée.', ['Allow' => $allow]);
        }

        throw new HttpException(404, 'Page introuvable.');
    }

    /**
     * @return array<string, string>|null
     */
    private function matchPath(string $pattern, string $path): ?array
    {
        if ($pattern === $path) {
            return [];
        }

        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/',
            static function (array $matches): string {
                $constraint = isset($matches[2]) && $matches[2] !== '' ? $matches[2] : '[a-z0-9-]+';

                return sprintf('(?P<%s>%s)', $matches[1], $constraint);
            },
            $pattern,
        );

        if ($regex === null) {
            return null;
        }

        if (preg_match('#^' . $regex . '$#', $path, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }

        return $params;
    }
}
