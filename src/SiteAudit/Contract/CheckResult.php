<?php

declare(strict_types=1);

namespace App\SiteAudit\Contract;

/**
 * Résultat chiffré d'un critère individuel d'audit.
 */
final readonly class CheckResult
{
    /**
     * @param array<string, scalar|null> $valueParams
     */
    public function __construct(
        public int $points,
        public string $valueKey,
        public array $valueParams = [],
    ) {
    }
}
