<?php

declare(strict_types=1);

namespace App\Career\Contract;

use App\Career\Entity\JobApplication;

/**
 * Lecture agrégée des candidatures exposée au module Dashboard.
 */
interface ApplicationStatsInterface
{
    public function countNew(): int;

    /**
     * @return list<JobApplication>
     */
    public function recentToProcess(int $limit = 6): array;
}
