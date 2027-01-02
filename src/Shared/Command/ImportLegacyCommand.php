<?php

declare(strict_types=1);

namespace App\Shared\Command;

use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Log\Logger;
use App\Shared\Legacy\LegacyConnectionConfig;
use App\Shared\Legacy\LegacyCvCopier;
use App\Shared\Legacy\LegacyRecordMapper;
use App\Shared\Repository\LegacySourceRepository;
use App\Shared\Repository\LegacyTargetRepository;
use InvalidArgumentException;
use RuntimeException;

/**
 * Reprend en mode à blanc ou réel les demandes, candidatures (et leurs CV) et abonnés depuis l'ancienne base.
 *
 * @phpstan-type SectionStats array{table_present: bool, read: int, written: int, skipped: array<string, int>}
 * @phpstan-type CvStats array{expected: int, copied: int, ready: int, already_present: int, missing: int}
 * @phpstan-type ImportPlan array{leads: list<array<string, mixed>>, applications: list<array<string, mixed>>, subscribers: list<array<string, mixed>>, cv_tasks: list<array{legacy: string, target: string}>, stats: array{leads: SectionStats, applications: SectionStats, subscribers: SectionStats}}
 */
final class ImportLegacyCommand implements CommandInterface
{
    /**
     * @param array<string, mixed> $mainDbConfig
     */
    public function __construct(
        private readonly LegacySourceRepository $sourceRepository,
        private readonly LegacyTargetRepository $targetRepository,
        private readonly LegacyRecordMapper $mapper,
        private readonly LegacyCvCopier $cvCopier,
        private readonly Logger $logger,
        private readonly array $mainDbConfig,
        private readonly string $env,
        private readonly string $projectRoot,
    ) {
    }

    public function name(): string
    {
        return 'app:import:legacy';
    }

    public function description(): string
    {
        return 'Reprend les demandes, candidatures (avec CV) et abonnés de l’ancienne base (à blanc par défaut, --execute pour écrire).';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        try {
            $config = LegacyConnectionConfig::fromArguments($arguments, $this->mainDbConfig, $this->env, $this->projectRoot);
            $snapshot = $this->sourceRepository->readAll($config);
            $state = $this->targetRepository->loadState();
            $plan = $this->prepareImportPlan($snapshot, $state);
            $cvStats = $this->executePlan($config, $plan);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $output->error($exception->getMessage());

            return 1;
        }

        $this->printReport($output, $config->execute, $plan['stats'], $cvStats);

        return 0;
    }

    /**
     * @param array{tables: array{contact_requests: bool, career_applications: bool, newsletter_subscribers: bool}, contact_requests: list<array<string, mixed>>, career_applications: list<array<string, mixed>>, newsletter_subscribers: list<array<string, mixed>>} $snapshot
     * @param array{lead_references: array<string, true>, lead_legacy_ids: array<int, true>, application_cvs_by_ref: array<string, string>, offer_ids_by_slug: array<string, int>, subscriber_emails: array<string, true>, subscriber_hashes: array<string, true>} $state
     * @return ImportPlan
     */
    private function prepareImportPlan(array $snapshot, array $state): array
    {
        [$leads, $leadStats] = $this->planLeads($snapshot['tables']['contact_requests'], $snapshot['contact_requests'], $state['lead_references'], $state['lead_legacy_ids']);
        [$applications, $cvTasks, $appStats] = $this->planApplications($snapshot['tables']['career_applications'], $snapshot['career_applications'], $state['application_cvs_by_ref'], $state['offer_ids_by_slug']);
        [$subscribers, $subStats] = $this->planSubscribers($snapshot['tables']['newsletter_subscribers'], $snapshot['newsletter_subscribers'], $state['subscriber_emails'], $state['subscriber_hashes']);

        return ['leads' => $leads, 'applications' => $applications, 'subscribers' => $subscribers, 'cv_tasks' => $cvTasks, 'stats' => ['leads' => $leadStats, 'applications' => $appStats, 'subscribers' => $subStats]];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, true> $refs
     * @param array<int, true> $ids
     * @return array{0: list<array<string, mixed>>, 1: SectionStats}
     */
    private function planLeads(bool $present, array $rows, array &$refs, array &$ids): array
    {
        $leads = [];
        $stats = $this->emptyStats($present, count($rows));
        foreach ($rows as $row) {
            $res = $this->mapper->mapLead($row, $refs, $ids);
            if ($res['ok']) {
                $leads[] = $res['data'];
            } else {
                $this->addSkip($stats, $res['reason']);
            }
        }
        $stats['written'] = count($leads);

        return [$leads, $stats];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, true> $emails
     * @param array<string, true> $hashes
     * @return array{0: list<array<string, mixed>>, 1: SectionStats}
     */
    private function planSubscribers(bool $present, array $rows, array &$emails, array &$hashes): array
    {
        $subscribers = [];
        $stats = $this->emptyStats($present, count($rows));
        foreach ($rows as $row) {
            $res = $this->mapper->mapSubscriber($row, $emails, $hashes);
            if ($res['ok']) {
                $subscribers[] = $res['data'];
            } else {
                $this->addSkip($stats, $res['reason']);
            }
        }
        $stats['written'] = count($subscribers);

        return [$subscribers, $stats];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, string> $existingCvsByRef
     * @param array<string, int> $offerIdsBySlug
     * @return array{0: list<array<string, mixed>>, 1: list<array{legacy: string, target: string}>, 2: SectionStats}
     */
    private function planApplications(bool $present, array $rows, array &$existingCvsByRef, array $offerIdsBySlug): array
    {
        $applications = [];
        $cvTasks = [];
        $stats = $this->emptyStats($present, count($rows));
        foreach ($rows as $row) {
            $res = $this->mapper->mapApplication($row, $existingCvsByRef, $offerIdsBySlug);
            if ($res['ok']) {
                $applications[] = $res['data'];
                $stats['written']++;
                $cvTasks[] = ['legacy' => $res['legacy_cv'], 'target' => $res['target_cv']];
                continue;
            }
            $this->addSkip($stats, $res['reason']);
            if (isset($res['legacy_cv'], $res['target_cv']) && $res['target_cv'] !== '') {
                $cvTasks[] = ['legacy' => $res['legacy_cv'], 'target' => $res['target_cv']];
            }
        }

        return [$applications, $cvTasks, $stats];
    }

    /**
     * @param ImportPlan $plan
     * @return CvStats
     */
    private function executePlan(LegacyConnectionConfig $config, array $plan): array
    {
        if ($config->execute && ($plan['leads'] !== [] || $plan['applications'] !== [] || $plan['subscribers'] !== [])) {
            $this->targetRepository->insertBatch($plan['leads'], $plan['applications'], $plan['subscribers']);
        }

        $cvStats = ['expected' => count($plan['cv_tasks']), 'copied' => 0, 'ready' => 0, 'already_present' => 0, 'missing' => 0];
        foreach ($plan['cv_tasks'] as $task) {
            $outcome = $this->cvCopier->process($config->cvDir, $task['legacy'], $task['target'], $config->execute);
            $cvStats[$outcome]++;
        }

        if ($config->execute) {
            $this->logger->info('Reprise des données anciennes exécutée.', [
                'leads_written' => $plan['stats']['leads']['written'],
                'applications_written' => $plan['stats']['applications']['written'],
                'subscribers_written' => $plan['stats']['subscribers']['written'],
                'cv_copied' => $cvStats['copied'],
                'cv_missing' => $cvStats['missing'],
            ]);
        }

        return $cvStats;
    }

    /**
     * @return SectionStats
     */
    private function emptyStats(bool $present, int $read): array
    {
        return ['table_present' => $present, 'read' => $read, 'written' => 0, 'skipped' => []];
    }

    /**
     * @param SectionStats $stats
     */
    private function addSkip(array &$stats, string $reason): void
    {
        $stats['skipped'][$reason] = ($stats['skipped'][$reason] ?? 0) + 1;
    }

    /**
     * @param array{leads: SectionStats, applications: SectionStats, subscribers: SectionStats} $stats
     * @param CvStats $cv
     */
    private function printReport(ConsoleOutput $output, bool $executed, array $stats, array $cv): void
    {
        $output->info($executed
            ? 'Mode : EXÉCUTION (--execute) — écritures enregistrées.'
            : 'Mode : À BLANC (aucune écriture — relancez avec --execute pour enregistrer).');

        $verb = $executed ? 'écrites' : 'à écrire';
        $this->printSection($output, 'Demandes (contact_requests -> lead)', $stats['leads'], $verb);
        $this->printSection($output, 'Candidatures (career_applications -> job_application)', $stats['applications'], $verb);
        $output->info(sprintf(
            'CV (var/storage/cv/) : %d attendu(s), %d %s, %d déjà présent(s), %d introuvable(s).',
            $cv['expected'],
            $executed ? $cv['copied'] : $cv['ready'],
            $executed ? 'copié(s)' : 'prêt(s) à copier',
            $cv['already_present'],
            $cv['missing'],
        ));
        $this->printSection($output, 'Abonnés (newsletter_subscribers -> newsletter_subscriber)', $stats['subscribers'], $verb);
    }

    /**
     * @param SectionStats $section
     */
    private function printSection(ConsoleOutput $output, string $title, array $section, string $verb): void
    {
        if (!$section['table_present']) {
            $output->info(sprintf('%s : table absente dans l’ancienne base (0 lue).', $title));

            return;
        }
        $ignoredTotal = array_sum($section['skipped']);
        $output->info(sprintf('%s : %d lue(s), %d %s, %d ignorée(s).', $title, $section['read'], $section['written'], $verb, $ignoredTotal));
        foreach ($section['skipped'] as $reason => $count) {
            $output->info(sprintf('  - ignorées (%s) : %d', $reason, $count));
        }
    }
}
