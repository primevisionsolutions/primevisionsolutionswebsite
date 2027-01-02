<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Repository\PublishedJobOfferRepository;
use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare au plan du site la page des carrières et les offres en ligne proposées à Google.
 */
final class CareerSitemapProvider implements SitemapProviderInterface
{
    public function __construct(
        private readonly PublishedJobOfferRepository $repository,
    ) {
    }

    public function entries(): iterable
    {
        $entries = [];
        $latest = null;
        foreach ($this->repository->findSitemapRows() as $row) {
            $modified = SitemapEntry::latestDate((string) $row['published_at'], (string) $row['updated_at']);
            $latest = max($latest, $modified);
            if ((bool) $row['is_indexable']) {
                $entries[] = new SitemapEntry('site_careers_show', ['slug' => (string) $row['slug']], $modified);
            }
        }

        yield new SitemapEntry('site_careers_index', [], $latest);
        yield from $entries;
    }
}
