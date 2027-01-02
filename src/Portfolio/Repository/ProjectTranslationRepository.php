<?php

declare(strict_types=1);

namespace App\Portfolio\Repository;

use App\Core\Database\Database;
use App\Portfolio\Contract\ProjectSeoTitleSyncInterface;
use App\Portfolio\Entity\ProjectTranslation;

/**
 * Accède aux traductions multilingues des réalisations en base de données.
 */
final class ProjectTranslationRepository implements ProjectSeoTitleSyncInterface
{
    public function __construct(
        private readonly Database $database,
        private readonly ProjectHydrator $hydrator,
    ) {
    }

    public function findTranslation(int $projectId, string $locale): ?ProjectTranslation
    {
        $row = $this->database->fetchOne(
            'SELECT project_id, locale, name, title, sector, duration, summary, card_text,
                    context_html, approach_html, approach_points_json, solution_json,
                    contents_json, disclaimer, seo_title, created_at, updated_at
             FROM project_translation
             WHERE project_id = :project_id AND locale = :locale
             LIMIT 1',
            ['project_id' => $projectId, 'locale' => $locale],
        );

        return $row !== null ? $this->hydrator->hydrateTranslation($row) : null;
    }

    /**
     * @return list<string>
     */
    public function findTranslatedLocales(int $projectId): array
    {
        $rows = $this->database->fetchAll(
            "SELECT locale FROM project_translation
             WHERE project_id = :project_id AND (TRIM(title) <> '' OR TRIM(name) <> '')",
            ['project_id' => $projectId],
        );

        return array_map(static fn (array $r): string => (string) $r['locale'], $rows);
    }

    /**
     * Liste les titres SEO des réalisations pour la synchronisation rejouable.
     *
     * @return list<array{project_id: int, slug: string, locale: string, seo_title: string|null}>
     */
    public function listSeoTitles(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT t.project_id, p.slug, t.locale, t.seo_title
             FROM project_translation t
             INNER JOIN project p ON p.id = t.project_id
             ORDER BY t.project_id ASC, t.locale ASC',
        );

        return array_map(static fn (array $row): array => [
            'project_id' => (int) $row['project_id'],
            'slug' => (string) $row['slug'],
            'locale' => (string) $row['locale'],
            'seo_title' => $row['seo_title'] !== null ? (string) $row['seo_title'] : null,
        ], $rows);
    }

    public function updateSeoTitle(int $projectId, string $locale, string $seoTitle): void
    {
        $this->database->execute(
            'UPDATE project_translation
             SET seo_title = :seo_title, updated_at = UTC_TIMESTAMP()
             WHERE project_id = :project_id AND locale = :locale',
            [
                'project_id' => $projectId,
                'locale' => strtolower(trim($locale)),
                'seo_title' => $seoTitle,
            ],
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function upsertTranslation(int $projectId, string $locale, array $data): void
    {
        $params = array_merge($data, [
            'project_id' => $projectId,
            'locale' => $locale,
        ]);

        $this->database->execute(
            'INSERT INTO project_translation (
                project_id, locale, name, title, sector, duration, summary, card_text,
                context_html, approach_html, approach_points_json, solution_json,
                contents_json, disclaimer, seo_title, created_at, updated_at
             ) VALUES (
                :project_id, :locale, :name, :title, :sector, :duration, :summary, :card_text,
                :context_html, :approach_html, :approach_points_json, :solution_json,
                :contents_json, :disclaimer, :seo_title, UTC_TIMESTAMP(), UTC_TIMESTAMP()
             )
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                title = VALUES(title),
                sector = VALUES(sector),
                duration = VALUES(duration),
                summary = VALUES(summary),
                card_text = VALUES(card_text),
                context_html = VALUES(context_html),
                approach_html = VALUES(approach_html),
                approach_points_json = VALUES(approach_points_json),
                solution_json = VALUES(solution_json),
                contents_json = VALUES(contents_json),
                disclaimer = VALUES(disclaimer),
                seo_title = VALUES(seo_title),
                updated_at = UTC_TIMESTAMP()',
            $params,
        );
    }
}
