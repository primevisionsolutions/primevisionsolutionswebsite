<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use App\Core\Container;
use App\Core\Kernel;
use App\Core\Routing\RouteCollector;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Vérifie que chaque route est constructible par le conteneur et que chaque route /admin déclare un rôle.
 */
final class RoutingTest extends TestCase
{
    /** @var list<string> */
    private const array PUBLIC_ADMIN_PATHS = [
        '/admin/connexion',
        '/admin/connexion/code',
        '/admin/login',
    ];

    public function testEveryRouteControllerCanBeBuiltAndAdminRoutesDeclareRole(): void
    {
        $kernel = new Kernel(dirname(__DIR__, 2));

        $containerProp = new ReflectionProperty($kernel, 'container');
        /** @var Container $container */
        $container = $containerProp->getValue($kernel);

        /** @var RouteCollector $collector */
        $collector = $container->get(RouteCollector::class);
        $routes = $collector->all();

        self::assertNotEmpty($routes, 'Aucune route déclarée.');

        $issues = [];
        foreach ($routes as $route) {
            if ($route->methods === []) {
                $issues[] = sprintf('Route %s (%s) sans méthode HTTP.', $route->name, $route->path);
            }

            $isAdmin = $route->path === '/admin' || str_starts_with($route->path, '/admin/');
            if ($isAdmin && !in_array($route->path, self::PUBLIC_ADMIN_PATHS, true) && $route->role === null) {
                $issues[] = sprintf('Route admin %s (%s) sans rôle.', $route->name, $route->path);
            }

            [$controllerClass, $action] = $route->handler;
            try {
                $controller = $container->get($controllerClass);
            } catch (\Throwable $e) {
                $issues[] = sprintf('Impossible de construire %s pour %s : %s', $controllerClass, $route->name, $e->getMessage());
                continue;
            }

            if (!method_exists($controller, $action)) {
                $issues[] = sprintf('Méthode manquante %s::%s pour %s.', $controllerClass, $action, $route->name);
                continue;
            }

            $method = new ReflectionMethod($controller, $action);
            if (!$method->isPublic()) {
                $issues[] = sprintf('Méthode non publique %s::%s pour %s.', $controllerClass, $action, $route->name);
            }
        }

        self::assertSame([], $issues, implode("\n", $issues));
    }
}
