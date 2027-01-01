<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare l'accueil, les services, les tarifs et l'agence au plan du site. Aucune date : aucune n'est connue avec certitude.
 */
final class PageSitemapProvider implements SitemapProviderInterface
{
    private const array ROUTES = [
        'site_home',
        'site_services',
        'site_service_web',
        'site_service_shop',
        'site_service_app',
        'site_service_mobile',
        'site_service_ux',
        'site_service_ai',
        'site_service_data',
        'site_service_maint',
        'site_pricing',
        'site_about',
        'site_legal',
        'site_privacy',
    ];

    public function entries(): iterable
    {
        foreach (self::ROUTES as $route) {
            yield new SitemapEntry($route);
        }
    }
}
