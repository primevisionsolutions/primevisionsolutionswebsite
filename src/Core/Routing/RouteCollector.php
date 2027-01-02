<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Security\AccountRole;
use RuntimeException;

/**
 * Collecte les routes déclarées par les modules et vérifie les droits sur /admin.
 */
final class RouteCollector
{
    /** @var list<string> */
    private const array PUBLIC_ADMIN_PATHS = [
        '/admin/connexion',
        '/admin/connexion/code',
        '/admin/login',
    ];

    /** @var list<Route> */
    private array $routes = [];

    /**
     * @param list<string> $methods
     * @param array{0: class-string, 1: string} $handler
     */
    public function add(
        string $name,
        array $methods,
        string $path,
        array $handler,
        ?AccountRole $role = null,
        int $priority = 0,
    ): void {
        $normalizedPath = '/' . ltrim($path, '/');
        if ($normalizedPath !== '/') {
            $normalizedPath = rtrim($normalizedPath, '/');
        }

        if ($this->isProtectedAdminPath($normalizedPath) && $role === null) {
            throw new RuntimeException(sprintf(
                'La route d\'administration « %s » (%s) doit déclarer un rôle.',
                $name,
                $normalizedPath,
            ));
        }

        $normalizedMethods = array_map(
            static fn (string $method): string => strtoupper(trim($method)),
            $methods,
        );

        $this->routes[] = new Route(
            name: $name,
            methods: $normalizedMethods,
            path: $normalizedPath,
            handler: $handler,
            role: $role,
            priority: $priority,
        );
    }

    /**
     * @return list<Route>
     */
    public function all(): array
    {
        return $this->routes;
    }

    private function isProtectedAdminPath(string $path): bool
    {
        if ($path !== '/admin' && !str_starts_with($path, '/admin/')) {
            return false;
        }

        return !in_array($path, self::PUBLIC_ADMIN_PATHS, true);
    }
}
