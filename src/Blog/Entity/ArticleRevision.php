<?php

declare(strict_types=1);

namespace App\Blog\Entity;

/**
 * Représente une version archivée d'un article dans une langue donnée.
 */
final readonly class ArticleRevision
{
    public function __construct(
        public int $id,
        public int $articleId,
        public string $locale,
        public string $title,
        public string $summary,
        public string $bodyJson,
        public ?int $authorAccountId,
        public string $createdAt,
    ) {
    }
}
