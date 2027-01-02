<?php

declare(strict_types=1);

namespace App\Blog\Contract;

/**
 * Vérifie si une adresse `/blog/{slug}` correspond à un article publié dans la langue affichée.
 */
interface PublishedArticleUrlCheckerInterface
{
    public function isAccessibleUrl(string $url, ?string $locale = null): bool;

    public function extractArticleSlug(string $url): ?string;
}
