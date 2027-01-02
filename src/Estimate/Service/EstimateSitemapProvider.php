<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare les simulateurs, le configurateur et la démonstration IA au plan du site. Aucune date : aucune n'est connue avec certitude.
 */
final class EstimateSitemapProvider implements SitemapProviderInterface
{
    private const array ROUTES = ['site_estimate', 'site_mobile_estimate', 'site_style', 'site_demo'];

    public function entries(): iterable
    {
        foreach (self::ROUTES as $route) {
            yield new SitemapEntry($route);
        }
    }
}
