<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Page\Repository\CustomPageRepository;
use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare au plan du site les pages principales, sans date car aucune n'est connue, et les pages ajoutées en ligne.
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

    public function __construct(
        private readonly CustomPageRepository $customPages,
    ) {
    }

    public function entries(): iterable
    {
        foreach (self::ROUTES as $route) {
            yield new SitemapEntry($route);
        }
        foreach ($this->customPages->findOnlineIndexable() as $page) {
            yield new SitemapEntry('site_custom_page', ['slug' => $page->slug], SitemapEntry::latestDate($page->publishedAt, $page->updatedAt));
        }
    }
}
