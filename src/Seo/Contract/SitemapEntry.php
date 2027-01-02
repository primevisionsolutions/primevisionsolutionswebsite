<?php

declare(strict_types=1);

namespace App\Seo\Contract;

use DateTimeImmutable;
use DateTimeZone;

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

    /**
     * Retient la plus récente des dates UTC connues, sans jamais en inventer une.
     */
    public static function latestDate(?string ...$utcDates): ?DateTimeImmutable
    {
        $known = array_filter($utcDates, static fn (?string $date): bool => $date !== null && $date !== '');

        return $known !== [] ? new DateTimeImmutable(max($known), new DateTimeZone('UTC')) : null;
    }
}
