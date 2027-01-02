<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Repository\PublishedArticleRepository;
use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare au plan du site la page du blog et les articles en ligne proposés à Google.
 */
final class BlogSitemapProvider implements SitemapProviderInterface
{
    private const string REFERENCE_LOCALE = 'fr';

    public function __construct(
        private readonly PublishedArticleRepository $repository,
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
                $entries[] = new SitemapEntry('site_blog_show', ['slug' => $item->slug], $modified);
            }
        }

        yield new SitemapEntry('site_blog_index', [], $latest);
        yield from $entries;
    }
}
