<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare les simulateurs et le configurateur au plan du site. Aucune date : aucune n'est connue avec certitude.
 */
final class EstimateSitemapProvider implements SitemapProviderInterface
{
    private const array ROUTES = ['site_estimate', 'site_mobile_estimate', 'site_style'];

    public function entries(): iterable
    {
        foreach (self::ROUTES as $route) {
            yield new SitemapEntry($route);
        }
    }
}
