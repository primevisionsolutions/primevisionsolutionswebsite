<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Contract\PublishedArticleUrlCheckerInterface;
use App\Blog\Repository\PublishedArticleReaderRepository;
use App\Localization\Contract\LocaleProviderInterface;

/**
 * Contrôle l'accessibilité des adresses `/blog/{slug}` selon les articles publiés dans la langue active.
 */
final class PublishedArticleUrlChecker implements PublishedArticleUrlCheckerInterface
{
    /** @var array<string, array<string, true>> */
    private array $publishedSlugsByLocale = [];

    public function __construct(
        private readonly PublishedArticleReaderRepository $repository,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    public function isAccessibleUrl(string $url, ?string $locale = null): bool
    {
        $slug = $this->extractArticleSlug($url);
        if ($slug === null) {
            return true;
        }

        $targetLocale = ($locale !== null && $locale !== '') ? strtolower($locale) : $this->locales->current();
        if (!isset($this->publishedSlugsByLocale[$targetLocale])) {
            $this->publishedSlugsByLocale[$targetLocale] = $this->repository->findPublishedSlugs($targetLocale);
        }

        return isset($this->publishedSlugsByLocale[$targetLocale][$slug]);
    }

    public function extractArticleSlug(string $url): ?string
    {
        $trimmed = trim($url);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || str_contains($trimmed, '://') || str_starts_with($trimmed, '//')) {
            return null;
        }

        $path = parse_url($trimmed, PHP_URL_PATH);
        if (!is_string($path)) {
            return null;
        }

        $normalized = rtrim($path, '/');
        if (!str_starts_with($normalized, '/blog/')) {
            return null;
        }

        $slug = substr($normalized, 6);
        if ($slug === '' || str_contains($slug, '/')) {
            return null;
        }

        $decoded = rawurldecode($slug);

        return ($decoded !== '' && !str_contains($decoded, '/')) ? $decoded : null;
    }
}
