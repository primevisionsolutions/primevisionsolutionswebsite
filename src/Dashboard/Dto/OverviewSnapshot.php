<?php

declare(strict_types=1);

namespace App\Dashboard\Dto;

/**
 * Synthèse immuable de l'activité affichée sur la page d'accueil du dashboard.
 */
final readonly class OverviewSnapshot
{
    /**
     * @param list<PendingItem> $pendingItems
     * @param list<WeeklyBucket> $weeklyBuckets
     * @param list<StatusBreakdown> $statusBreakdowns
     * @param list<array{labelKey: string, count: int, routeName: string}> $onlineCounts
     */
    public function __construct(
        public int $newLeadsCount,
        public int $newApplicationsCount,
        public string $openingSentence,
        public array $pendingItems,
        public int $weeklyTotal,
        public array $weeklyBuckets,
        public array $statusBreakdowns,
        public array $onlineCounts,
    ) {
    }
}
