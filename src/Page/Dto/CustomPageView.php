<?php

declare(strict_types=1);

namespace App\Page\Dto;

/**
 * Page ajoutée prête à afficher, dans la langue du visiteur.
 */
final readonly class CustomPageView
{
    public function __construct(
        public string $url,
        public string $title,
        public string $summary,
        public string $bodyHtml,
        public ?string $seoTitle,
        public bool $isIndexable,
        public bool $isPreview,
    ) {
    }
}
