<?php

declare(strict_types=1);

namespace App\Dashboard\Dto;

/**
 * Répartition des demandes par statut dans le bloc « Où en sont vos demandes ».
 */
final readonly class StatusBreakdown
{
    public function __construct(
        public string $status,
        public string $labelKey,
        public int $count,
        public int $widthPercent,
        public string $url,
    ) {
    }
}
