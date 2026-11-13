<?php
declare(strict_types=1);

// Routage : chemin de l'URL => fichier de pages/. Aucune valeur issue de l'utilisateur n'est incluse.
final class Router
{
    /** @return array{page?:string,get?:array<string,string>,redirect?:string} */
    public static function resolve(string $uri, array $routes, array $slugs): array
    {
        $path = rawurldecode((string)parse_url($uri, PHP_URL_PATH));
        if (PVS_BASE !== '' && strncmp($path, PVS_BASE, strlen(PVS_BASE)) === 0) $path = substr($path, strlen(PVS_BASE));
        if ($path === '') $path = '/';

        if (!preg_match('#^/[A-Za-z0-9/_.-]*$#', $path) || str_contains($path, '..')) return self::notFound();
        if ($path === '/index.php') return ['redirect' => '/'];
        if ($path === '/carriere') return ['redirect' => '/carrieres'];
        if ($path === '/admin' || $path === '/admin/') return ['redirect' => '/admin/index.php'];
        if ($path !== '/' && str_ends_with($path, '/')) return ['redirect' => rtrim($path, '/')];

        if (isset($routes[$path])) return ['page' => $routes[$path], 'get' => []];

        $slug = ltrim($path, '/');
        $k = array_search($slug, $slugs, true);
        if ($k !== false) return ['page' => 'service', 'get' => ['s' => (string)$k]];
        if (preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m)) return ['page' => 'article', 'get' => ['a' => $m[1]]];
        if (preg_match('#^/equipe/([a-z0-9-]+)$#', $path, $m)) return ['page' => 'equipe', 'get' => ['m' => $m[1]]];
        if (preg_match('#^/realisations/([a-z0-9-]+)$#', $path, $m)) return ['page' => 'realisation', 'get' => ['r' => $m[1]]];
        if (preg_match('#^/carrieres/([a-z0-9-]+)$#', $path, $m)) return ['page' => 'carriere', 'get' => ['j' => $m[1]]];
        if (preg_match('#^/([a-z0-9-]+)$#', $path, $m)) return ['page' => 'page', 'get' => ['p' => $m[1]]]; // pages créées dans /admin

        return self::notFound();
    }

    private static function notFound(): array
    {
        return ['page' => '404', 'get' => []];
    }
}
