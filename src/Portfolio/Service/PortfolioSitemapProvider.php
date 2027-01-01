<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use App\Portfolio\Repository\PublishedProjectRepository;
use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare au plan du site la page des réalisations et les projets en ligne proposés à Google.
 */
final class PortfolioSitemapProvider implements SitemapProviderInterface
{
    private const string REFERENCE_LOCALE = 'fr';

    public function __construct(
        private readonly PublishedProjectRepository $repository,
    ) {
    }

    public function entries(): iterable
    {
        $items = $this->repository->findAll();
        $translations = $this->repository->findTranslations(array_column($items, 'id'), self::REFERENCE_LOCALE);
        $entries = [];
        $latest = null;
        foreach ($items as $item) {
            if (!isset($translations[$item->id])) {
                continue;
            }
            $modified = SitemapEntry::latestDate($item->publishedAt, $item->updatedAt);
            $latest = max($latest, $modified);
            if ($item->isIndexable) {
                $entries[] = new SitemapEntry('site_projects_show', ['slug' => $item->slug], $modified);
            }
        }

        yield new SitemapEntry('site_projects_index', [], $latest);
        yield from $entries;
    }
}
