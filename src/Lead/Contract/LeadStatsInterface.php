<?php

declare(strict_types=1);

namespace App\Lead\Contract;

use App\Lead\Entity\Lead;

/**
 * Lecture agrégée des demandes exposée au module Dashboard.
 */
interface LeadStatsInterface
{
    public function countNew(): int;

    /**
     * @return array<string, int>
     */
    public function countByStatus(): array;

    /**
     * @return list<int>
     */
    public function weeklyCounts(int $weeks = 8): array;

    /**
     * @return list<Lead>
     */
    public function recentToProcess(int $limit = 6): array;
}
