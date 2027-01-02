<?php

declare(strict_types=1);

namespace App\Blog\Entity;

/**
 * Représente la traduction d'un article dans une langue donnée.
 */
final readonly class ArticleTranslation
{
    public function __construct(
        public int $articleId,
        public string $locale,
        public string $title,
        public string $summary,
        public string $bodyJson,
        public ?string $seoTitle,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
