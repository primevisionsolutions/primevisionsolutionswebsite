<?php

declare(strict_types=1);

namespace App\Newsletter\Contract;

/**
 * Lecture agrégée des abonnés newsletter exposée au module Dashboard.
 */
interface SubscriberStatsInterface
{
    public function countConfirmed(): int;
}
