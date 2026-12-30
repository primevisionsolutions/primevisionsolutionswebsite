<?php

declare(strict_types=1);

namespace App\Dashboard\Service;

use App\Career\Contract\ApplicationStatsInterface;
use App\Dashboard\Dto\OverviewSnapshot;
use App\Dashboard\Dto\PendingItem;
use App\Dashboard\Dto\StatusBreakdown;
use App\Dashboard\Dto\WeeklyBucket;
use App\Lead\Contract\LeadStatsInterface;
use App\Lead\Enum\LeadStatus;
use App\Newsletter\Contract\SubscriberStatsInterface;

/**
 * Agrège les indicateurs de l'accueil du dashboard via les contrats de lecture des modules.
 */
final class ActivityOverview
{
    private const int PENDING_LIMIT = 6;
    private const int WEEKS = 8;

    public function __construct(
        private readonly LeadStatsInterface $leadStats,
        private readonly ApplicationStatsInterface $applicationStats,
        private readonly SubscriberStatsInterface $subscriberStats,
    ) {
    }

    public function snapshot(): OverviewSnapshot
    {
        $newLeads = $this->leadStats->countNew();
        $newApps = $this->applicationStats->countNew();
        $statusCounts = $this->leadStats->countByStatus();
        $weeklyRaw = $this->leadStats->weeklyCounts(self::WEEKS);

        return new OverviewSnapshot(
            newLeadsCount: $newLeads,
            newApplicationsCount: $newApps,
            openingSentence: $this->buildOpeningSentence($newLeads, $newApps),
            pendingItems: $this->buildPendingItems(),
            weeklyTotal: array_sum($weeklyRaw),
            weeklyBuckets: $this->buildWeeklyBuckets($weeklyRaw),
            statusBreakdowns: $this->buildStatusBreakdowns($statusCounts),
            onlineCounts: $this->buildOnlineCounts(),
        );
    }

    private function buildOpeningSentence(int $newLeads, int $newApps): string
    {
        if ($newLeads === 0 && $newApps === 0) {
            return 'Tout est à jour. Aucune réponse en attente.';
        }

        $parts = [];
        if ($newLeads > 0) {
            $parts[] = $newLeads . ' ' . ($newLeads > 1 ? 'nouvelles demandes' : 'nouvelle demande');
        }
        if ($newApps > 0) {
            $parts[] = $newApps . ' ' . ($newApps > 1 ? 'nouvelles candidatures' : 'nouvelle candidature');
        }

        $verb = ($newLeads + $newApps) > 1 ? 'attendent' : 'attend';

        return implode(' et ', $parts) . ' ' . $verb . ' une réponse.';
    }

    /**
     * @return list<PendingItem>
     */
    private function buildPendingItems(): array
    {
        $items = [];
        foreach ($this->leadStats->recentToProcess(self::PENDING_LIMIT) as $lead) {
            $subtitle = $lead->serviceCode !== null ? $lead->serviceCode : $lead->source->value;
            if ($lead->company !== null && $lead->company !== '') {
                $subtitle .= ', ' . $lead->company;
            }
            $items[] = new PendingItem(
                kind: 'lead',
                id: $lead->id,
                name: $lead->name,
                subtitle: $subtitle,
                statusLabelKey: $lead->status->labelKey(),
                badgeTone: $lead->status->badgeTone(),
                createdAtUtc: $lead->createdAt,
                url: '/admin/demandes/' . $lead->id,
                isNew: $lead->status === LeadStatus::New,
            );
        }

        foreach ($this->applicationStats->recentToProcess(self::PENDING_LIMIT) as $app) {
            $items[] = new PendingItem(
                kind: 'application',
                id: $app->id,
                name: $app->fullName(),
                subtitle: 'Candidature, ' . $app->offerTitle,
                statusLabelKey: $app->status->labelKey(),
                badgeTone: $app->status->badgeTone(),
                createdAtUtc: $app->createdAt,
                url: '/admin/candidatures/' . $app->id,
                isNew: $app->status->value === 'new',
            );
        }

        usort($items, static function (PendingItem $a, PendingItem $b): int {
            $newCmp = ($a->isNew ? 0 : 1) <=> ($b->isNew ? 0 : 1);
            if ($newCmp !== 0) {
                return $newCmp;
            }

            return strcmp($b->createdAtUtc, $a->createdAtUtc);
        });

        return array_slice($items, 0, self::PENDING_LIMIT);
    }

    /**
     * @param list<int> $counts
     * @return list<WeeklyBucket>
     */
    private function buildWeeklyBuckets(array $counts): array
    {
        $max = max(1, ...($counts !== [] ? $counts : [0]));
        $buckets = [];
        foreach ($counts as $index => $count) {
            $weeksAgo = (self::WEEKS - 1) - $index;
            $label = match ($weeksAgo) {
                0 => 'cette semaine',
                1 => 'la semaine dernière',
                default => 'il y a ' . $weeksAgo . ' semaines',
            };
            $buckets[] = new WeeklyBucket(
                index: $index,
                count: $count,
                heightPercent: $count > 0 ? max(4, (int) round(($count / $max) * 100)) : 2,
                label: $label,
            );
        }

        return $buckets;
    }

    /**
     * @param array<string, int> $counts
     * @return list<StatusBreakdown>
     */
    private function buildStatusBreakdowns(array $counts): array
    {
        $totalValid = max(1, array_sum(array_filter(
            $counts,
            static fn (string $k): bool => $k !== LeadStatus::Spam->value,
            ARRAY_FILTER_USE_KEY,
        )));

        $displayed = [
            LeadStatus::New,
            LeadStatus::InProgress,
            LeadStatus::QuoteSent,
            LeadStatus::Won,
            LeadStatus::Lost,
        ];

        $result = [];
        foreach ($displayed as $status) {
            $count = (int) ($counts[$status->value] ?? 0);
            $result[] = new StatusBreakdown(
                status: $status->value,
                labelKey: $status->labelKey(),
                count: $count,
                widthPercent: (int) round(($count / $totalValid) * 100),
                url: '/admin/demandes?status=' . $status->value,
            );
        }

        return $result;
    }

    /**
     * @return list<array{labelKey: string, count: int, url: string}>
     */
    private function buildOnlineCounts(): array
    {
        return [
            ['labelKey' => 'admin.home.online.articles', 'count' => 0, 'url' => '/admin/articles'],
            ['labelKey' => 'admin.home.online.projects', 'count' => 0, 'url' => '/admin/realisations'],
            ['labelKey' => 'admin.home.online.jobs', 'count' => 0, 'url' => '/admin/offres'],
            ['labelKey' => 'admin.home.online.newsletter', 'count' => $this->subscriberStats->countConfirmed(), 'url' => '/admin/newsletter'],
        ];
    }
}
