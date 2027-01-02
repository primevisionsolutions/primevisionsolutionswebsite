<?php

declare(strict_types=1);

namespace App\Dashboard\Service;

use App\Blog\Contract\ArticleStatsInterface;
use App\Career\Contract\ApplicationStatsInterface;
use App\Career\Contract\JobOfferStatsInterface;
use App\Dashboard\Dto\OverviewSnapshot;
use App\Dashboard\Dto\PendingItem;
use App\Dashboard\Dto\StatusBreakdown;
use App\Dashboard\Dto\WeeklyBucket;
use App\Lead\Contract\LeadStatsInterface;
use App\Lead\Enum\LeadStatus;
use App\Newsletter\Contract\SubscriberStatsInterface;
use App\Portfolio\Contract\ProjectStatsInterface;
use App\Shared\Text\AdminTranslations;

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
        private readonly ArticleStatsInterface $articleStats,
        private readonly ProjectStatsInterface $projectStats,
        private readonly JobOfferStatsInterface $jobOfferStats,
        private readonly AdminTranslations $translations,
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
            return $this->translations->get('admin.home.opening.empty');
        }

        $parts = [];
        if ($newLeads > 0) {
            $key = $newLeads > 1 ? 'admin.home.opening.lead_many' : 'admin.home.opening.lead_one';
            $parts[] = $this->translations->get($key, ['count' => $newLeads]);
        }
        if ($newApps > 0) {
            $key = $newApps > 1 ? 'admin.home.opening.app_many' : 'admin.home.opening.app_one';
            $parts[] = $this->translations->get($key, ['count' => $newApps]);
        }

        $suffixKey = ($newLeads + $newApps) > 1 ? 'admin.home.opening.suffix_many' : 'admin.home.opening.suffix_one';

        return implode($this->translations->get('admin.home.opening.and'), $parts) . $this->translations->get($suffixKey);
    }

    /**
     * @return list<PendingItem>
     */
    private function buildPendingItems(): array
    {
        $items = array_merge($this->collectLeadItems(), $this->collectApplicationItems());

        usort($items, static function (PendingItem $a, PendingItem $b): int {
            $newCmp = ($a->isNew ? 0 : 1) <=> ($b->isNew ? 0 : 1);

            return $newCmp !== 0 ? $newCmp : strcmp($b->createdAtUtc, $a->createdAtUtc);
        });

        return array_slice($items, 0, self::PENDING_LIMIT);
    }

    /**
     * @return list<PendingItem>
     */
    private function collectLeadItems(): array
    {
        $items = [];
        foreach ($this->leadStats->recentToProcess(self::PENDING_LIMIT) as $lead) {
            $subtitle = $lead->serviceCode !== null
                ? $this->translations->get('admin.leads.service.' . $lead->serviceCode, [], $lead->serviceCode)
                : $this->translations->get('admin.leads.source.' . $lead->source->value, [], $lead->source->value);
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

        return $items;
    }

    /**
     * @return list<PendingItem>
     */
    private function collectApplicationItems(): array
    {
        $items = [];
        $appPrefix = $this->translations->get('admin.home.todo_application_prefix');
        foreach ($this->applicationStats->recentToProcess(self::PENDING_LIMIT) as $app) {
            $items[] = new PendingItem(
                kind: 'application',
                id: $app->id,
                name: $app->fullName(),
                subtitle: $appPrefix . $app->offerTitle,
                statusLabelKey: $app->status->labelKey(),
                badgeTone: $app->status->badgeTone(),
                createdAtUtc: $app->createdAt,
                url: '/admin/candidatures/' . $app->id,
                isNew: $app->status->value === 'new',
            );
        }

        return $items;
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
            $when = match ($weeksAgo) {
                0 => $this->translations->get('admin.home.weekly_this_week'),
                1 => $this->translations->get('admin.home.weekly_last_week'),
                default => $this->translations->get('admin.home.weekly_weeks_ago', ['count' => $weeksAgo]),
            };
            $unit = $this->translations->get($count > 1 ? 'admin.home.weekly_unit_many' : 'admin.home.weekly_unit_one');
            $buckets[] = new WeeklyBucket(
                index: $index,
                count: $count,
                heightPercent: $count > 0 ? max(4, (int) round(($count / $max) * 100)) : 2,
                label: $unit . ' ' . $when,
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

        $displayed = [LeadStatus::New, LeadStatus::InProgress, LeadStatus::QuoteSent, LeadStatus::Won, LeadStatus::Lost];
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
     * @return list<array{labelKey: string, count: int, routeName: string}>
     */
    private function buildOnlineCounts(): array
    {
        return [
            ['labelKey' => 'admin.home.online.articles', 'count' => $this->articleStats->countPublished(), 'routeName' => 'admin_articles_index'],
            ['labelKey' => 'admin.home.online.projects', 'count' => $this->projectStats->countPublished(), 'routeName' => 'admin_projects_index'],
            ['labelKey' => 'admin.home.online.jobs', 'count' => $this->jobOfferStats->countPublished(), 'routeName' => 'admin_jobs_index'],
            ['labelKey' => 'admin.home.online.newsletter', 'count' => $this->subscriberStats->countConfirmed(), 'routeName' => 'admin_newsletter_index'],
        ];
    }
}
