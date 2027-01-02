<?php

declare(strict_types=1);

namespace App\Activity\Entity;

/**
 * Représente une entrée du journal des actions du tableau de bord.
 */
final readonly class ActivityLog
{
    /**
     * @param array<string, scalar|null> $context
     */
    public function __construct(
        public int $id,
        public ?int $accountId,
        public string $action,
        public string $target,
        public array $context,
        public string $createdAt,
    ) {
    }
}
