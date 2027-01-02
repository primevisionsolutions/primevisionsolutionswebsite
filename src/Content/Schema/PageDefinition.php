<?php

declare(strict_types=1);

namespace App\Content\Schema;

/**
 * Définition immuable des sections et champs modifiables d'une page.
 */
final readonly class PageDefinition
{
    /**
     * @param array<string, SectionDefinition> $sections
     */
    public function __construct(
        public string $page,
        public string $label,
        public string $url,
        public array $sections,
    ) {
    }
}
