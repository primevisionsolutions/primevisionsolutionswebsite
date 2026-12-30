<?php

declare(strict_types=1);

namespace App\Page\Entity;

/**
 * Représente le contenu traduit d'une page ajoutée dans une langue donnée.
 */
final readonly class CustomPageTranslation
{
    public function __construct(
        public int $customPageId,
        public string $locale,
        public string $title,
        public string $summary,
        public string $bodyHtml,
        public ?string $seoTitle,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
