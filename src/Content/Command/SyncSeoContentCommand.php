<?php

declare(strict_types=1);

namespace App\Content\Command;

use App\Content\Repository\ContentValueRepository;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Portfolio\Repository\ProjectTranslationRepository;

/**
 * Met à jour en base les textes SEO restés identiques à l'ancien défaut et signale ceux personnalisés.
 */
final class SyncSeoContentCommand implements CommandInterface
{
    private const string OLD_PROJECT_SUFFIX = ' – Prime Vision Solutions';
    private const string NEW_PROJECT_SUFFIX = ' | Prime Vision';

    /**
     * @param list<array{key: string, locale: string, old: string, new: string}> $contentMappings
     * @param array<string, array<string, string>> $projectSeoTitles
     */
    public function __construct(
        private readonly ContentValueRepository $contents,
        private readonly ProjectTranslationRepository $projects,
        private readonly array $contentMappings,
        private readonly array $projectSeoTitles,
    ) {
    }

    public function name(): string
    {
        return 'app:seo:sync-content';
    }

    public function description(): string
    {
        return 'Remplace en base les anciens défauts SEO non personnalisés et met à jour les titres SEO des réalisations.';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $updated = 0;
        $skipped = 0;
        $custom = 0;

        foreach ($this->contentMappings as $entry) {
            $status = $this->syncContentEntry($entry['key'], $entry['locale'], $entry['old'], $entry['new'], $output);
            if ($status === 'updated') {
                $updated++;
            } elseif ($status === 'custom') {
                $custom++;
            } else {
                $skipped++;
            }
        }

        $projUpdated = $this->syncProjectTitles($output, $custom);
        $output->info(sprintf(
            'Synchronisation SEO : %d mis à jour (%d réalisation(s)), %d déjà à jour/absents, %d personnalisé(s) signalé(s).',
            $updated,
            $projUpdated,
            $skipped,
            $custom,
        ));

        return 0;
    }

    private function syncContentEntry(string $key, string $locale, string $old, string $new, ConsoleOutput $output): string
    {
        $existing = $this->contents->findOne($key, $locale);
        if ($existing === null) {
            return 'skipped';
        }

        $current = is_string($existing->value) ? $existing->value : null;
        if ($current === $new) {
            return 'skipped';
        }
        if ($current === $old) {
            $this->contents->upsert($key, $locale, $new);
            $output->info(sprintf('Mis à jour : %s [%s]', $key, $locale));

            return 'updated';
        }

        $output->info(sprintf('Personnalisé (conservé) : %s [%s]', $key, $locale));

        return 'custom';
    }

    private function syncProjectTitles(ConsoleOutput $output, int &$custom): int
    {
        $updated = 0;
        foreach ($this->projects->listSeoTitles() as $row) {
            $current = $row['seo_title'] !== null ? trim($row['seo_title']) : '';
            $target = $this->projectSeoTitles[$row['slug']][$row['locale']] ?? null;

            if ($current !== '' && str_ends_with($current, self::OLD_PROJECT_SUFFIX)) {
                $next = substr($current, 0, -strlen(self::OLD_PROJECT_SUFFIX)) . self::NEW_PROJECT_SUFFIX;
                $this->projects->updateSeoTitle($row['project_id'], $row['locale'], $next);
                $output->info(sprintf('Titre réalisation mis à jour : %s [%s]', $row['slug'], $row['locale']));
                $updated++;
                continue;
            }

            if ($target !== null) {
                if ($current === '') {
                    $this->projects->updateSeoTitle($row['project_id'], $row['locale'], $target);
                    $output->info(sprintf('Titre SEO réalisation ajouté : %s [%s]', $row['slug'], $row['locale']));
                    $updated++;
                } elseif ($current !== $target) {
                    $output->info(sprintf('Titre SEO réalisation personnalisé (conservé) : %s [%s]', $row['slug'], $row['locale']));
                    $custom++;
                }
            }
        }

        return $updated;
    }
}
