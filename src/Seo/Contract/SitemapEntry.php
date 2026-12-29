<?php

declare(strict_types=1);

namespace App\Seo\Contract;

use DateTimeImmutable;

/**
 * Entrée déclarée par un module pour la génération du plan du site XML.
 */
final readonly class SitemapEntry
{
    /**
     * @param array<string, string|int> $routeParams
     */
    public function __construct(
        public string $routeName,
        public array $routeParams = [],
        public ?DateTimeImmutable $lastModified = null,
    ) {
    }
}
