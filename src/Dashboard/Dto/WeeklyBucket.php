<?php

declare(strict_types=1);

namespace App\Dashboard\Dto;

/**
 * Barre d'une semaine glissante dans le graphique des demandes reçues.
 */
final readonly class WeeklyBucket
{
    public function __construct(
        public int $index,
        public int $count,
        public int $heightPercent,
        public string $label,
    ) {
    }
}
