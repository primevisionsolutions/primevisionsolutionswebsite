<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Routeur par liste blanche : un chemin d'URL est associé à un nom de page connu.
 *
 * Aucune valeur saisie par le visiteur n'est utilisée pour construire un chemin de fichier :
 * les paramètres dynamiques (slugs) sont validés par expression régulière stricte.
 */
final class Router
{
    /**
     * Routes dynamiques « préfixe/slug » => [page, nom du paramètre].
     * Pour ajouter un type de contenu, il suffit d'ajouter une ligne (principe ouvert/fermé).
     */
    private const SLUG_ROUTES = [
        'blog'         => ['article', 'a'],
        'equipe'       => ['equipe', 'm'],
        'realisations' => ['realisation', 'r'],
        'carrieres'    => ['carriere', 'j'],
    ];

    /** Redirections permanentes historiques. */
    private const REDIRECTS = [
        '/index.php' => '/',
        '/carriere'  => '/carrieres',
        '/admin'     => '/admin/index.php',
        '/admin/'    => '/admin/index.php',
    ];

    /**
     * @param array<string, string>     $staticRoutes chemin exact => page (config/routes.php)
     * @param array<string, string>     $serviceSlugs code service => slug d'URL (config/catalog.php)
     */
    public function __construct(
        private readonly array $staticRoutes,
        private readonly array $serviceSlugs,
        private readonly string $basePath = '',
    ) {
    }

    public function match(string $uri): RouteMatch
    {
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath));
        }
        if ($path === '') {
            $path = '/';
        }

        if (!preg_match('#^/[A-Za-z0-9/_.-]*$#', $path) || str_contains($path, '..')) {
            return RouteMatch::notFound();
        }
        if (isset(self::REDIRECTS[$path])) {
            return RouteMatch::redirect(self::REDIRECTS[$path]);
        }
        if ($path !== '/' && str_ends_with($path, '/')) {
            return RouteMatch::redirect(rtrim($path, '/'));
        }
        if (isset($this->staticRoutes[$path])) {
            return RouteMatch::page($this->staticRoutes[$path]);
        }

        $slug = ltrim($path, '/');
        $serviceCode = array_search($slug, $this->serviceSlugs, true);
        if ($serviceCode !== false) {
            return RouteMatch::page('service', ['s' => (string) $serviceCode]);
        }

        if (preg_match('#^/([a-z]+)/([a-z0-9-]+)$#', $path, $m) && isset(self::SLUG_ROUTES[$m[1]])) {
            [$page, $param] = self::SLUG_ROUTES[$m[1]];

            return RouteMatch::page($page, [$param => $m[2]]);
        }

        // Pages libres créées depuis le tableau de bord.
        if (preg_match('#^/([a-z0-9-]+)$#', $path, $m)) {
            return RouteMatch::page('page', ['p' => $m[1]]);
        }

        return RouteMatch::notFound();
    }
}
