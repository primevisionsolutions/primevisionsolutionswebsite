<?php

declare(strict_types=1);

namespace App\Core\Routing;

use InvalidArgumentException;

/**
 * Génère une URL relative ou absolue à partir du nom d'une route et de ses paramètres.
 */
final class UrlGenerator
{
    /** @var array<string, Route> */
    private array $byName = [];

    /**
     * @param list<Route> $routes
     */
    public function __construct(
        array $routes,
        private readonly string $baseUrl = '',
    ) {
        foreach ($routes as $route) {
            $this->byName[$route->name] = $route;
        }
    }

    /**
     * @param array<string, string|int> $params
     */
    public function path(string $name, array $params = []): string
    {
        $route = $this->byName[$name] ?? null;
        if ($route === null) {
            throw new InvalidArgumentException(sprintf('Route inconnue : %s', $name));
        }

        $used = [];
        $url = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::[^}]+)?\}/',
            static function (array $matches) use ($params, &$used, $name): string {
                $key = $matches[1];
                if (!array_key_exists($key, $params)) {
                    throw new InvalidArgumentException(sprintf(
                        'Paramètre manquant « %s » pour la route « %s ».',
                        $key,
                        $name,
                    ));
                }
                $used[$key] = true;

                return rawurlencode((string) $params[$key]);
            },
            $route->path,
        );

        $extra = array_diff_key($params, $used);
        $path = $url ?? $route->path;
        if ($extra !== []) {
            $path .= '?' . http_build_query($extra);
        }

        return $path;
    }

    /**
     * @param array<string, string|int> $params
     */
    public function absolute(string $name, array $params = []): string
    {
        return rtrim($this->baseUrl, '/') . $this->path($name, $params);
    }
}
