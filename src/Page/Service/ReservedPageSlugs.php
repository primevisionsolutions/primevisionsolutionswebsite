<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Core\Routing\RouteCollector;

/**
 * Vérifie qu'une adresse de page ajoutée n'entre pas en conflit avec une route ou un préfixe réservé (Q9).
 */
final class ReservedPageSlugs
{
    /** @var list<string> */
    private const array RESERVED_SLUGS = [
        // Préfixes système (Q9)
        'admin', 'blog', 'realisations', 'carrieres', 'equipe', 'assets', 'media',
        // Principales, services, outils, légales, envois, technique et redirections (01-ANALYSE-TECHNIQUE.md)
        'services', 'tarifs', 'contact', 'about',
        'creation-site-web', 'creation-boutique-en-ligne', 'application-sur-mesure',
        'developpement-application-mobile-ios-android', 'chatbot-ia-et-automatisation',
        'analyse-ingenierie-donnees-data-science', 'design-ui-ux', 'maintenance-site-web',
        'audit-gratuit', 'simulateur', 'simulateur-mobile', 'configurateur-style', 'demo-ia',
        'mentions-legales', 'confidentialite',
        'simulateur-lead', 'simulateur-pdf', 'audit-run', 'audit-pdf', 'audit-lead',
        'atelier-lead', 'chatbot-lead', 'chatbot-ask', 'newsletter',
        'sitemap.xml', 'robots.txt', 'site.webmanifest', 'carriere', 'index.php',
    ];

    public function __construct(
        private readonly RouteCollector $routes,
    ) {
    }

    public function isReserved(string $slug): bool
    {
        $normalized = strtolower(ltrim(trim($slug), '/'));
        if ($normalized === '' || in_array($normalized, self::RESERVED_SLUGS, true)) {
            return true;
        }
        if (str_starts_with($normalized, '.well-known')) {
            return true;
        }

        foreach ($this->routes->all() as $route) {
            $routeSlug = strtolower(ltrim($route->path, '/'));
            if ($routeSlug === $normalized || str_starts_with($routeSlug, $normalized . '/')) {
                return true;
            }
        }

        return false;
    }

    public function hasRoute(string $routeName): bool
    {
        foreach ($this->routes->all() as $route) {
            if ($route->name === $routeName) {
                return true;
            }
        }

        return false;
    }
}
