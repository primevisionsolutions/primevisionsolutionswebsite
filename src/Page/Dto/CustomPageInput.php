<?php

declare(strict_types=1);

namespace App\Page\Dto;

use App\Shared\Enum\PublicationStatus;

/**
 * Transporte les données saisies dans le formulaire d'une page ajoutée.
 */
final readonly class CustomPageInput
{
    public function __construct(
        public string $locale,
        public string $action,
        public int $version,
        public string $title,
        public string $summary,
        public string $seoTitle,
        public ?string $bodyHtml,
        public string $slug,
        public PublicationStatus $status,
        public string $publishedAtInput,
        public ?string $publishedAtUtc,
        public bool $isIndexable,
    ) {
    }
}
