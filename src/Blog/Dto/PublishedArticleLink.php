<?php

declare(strict_types=1);

namespace App\Blog\Dto;

/**
 * Représente le lien public d'un article publié affiché en lecture complémentaire.
 */
final readonly class PublishedArticleLink
{
    public function __construct(
        public string $url,
        public string $topic,
        public string $title,
    ) {
    }
}
