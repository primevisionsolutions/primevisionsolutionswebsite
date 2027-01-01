<?php

declare(strict_types=1);

namespace App\Blog\Dto;

/**
 * Porte les données prêtes à afficher d'une carte article sur la page du blog.
 */
final readonly class ArticleCard
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $url,
        public string $topic,
        public string $topicLabel,
        public string $title,
        public string $summary,
        public string $publishedAtIso,
        public string $publishedAtFrench,
        public int $publishedTimestamp,
        public int $readingMinutes,
        public ?string $coverUrl,
        public ?string $coverSrcset,
        public ?string $coverAlt,
        public ?int $coverWidth,
        public ?int $coverHeight,
        public string $gridSpan,
        public string $searchText,
    ) {
    }
}
