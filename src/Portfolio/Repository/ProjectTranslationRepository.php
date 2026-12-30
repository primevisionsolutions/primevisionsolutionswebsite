<?php

declare(strict_types=1);

namespace App\Portfolio\Repository;

use App\Core\Database\Database;
use App\Portfolio\Entity\ProjectTranslation;

/**
 * Accède aux traductions multilingues des réalisations en base de données.
 */
final class ProjectTranslationRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly ProjectHydrator $hydrator,
    ) {
    }

    public function findTranslation(int $projectId, string $locale): ?ProjectTranslation
    {
        $row = $this->database->fetchOne(
            'SELECT project_id, locale, name, title, sector, summary, challenge_html,
                    context_html, approach_html, approach_points_json, solution_json,
                    results_json, contents_json, disclaimer, seo_title, created_at, updated_at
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
                project_id, locale, name, title, sector, summary, challenge_html,
                context_html, approach_html, approach_points_json, solution_json,
                results_json, contents_json, disclaimer, seo_title, created_at, updated_at
             ) VALUES (
                :project_id, :locale, :name, :title, :sector, :summary, :challenge_html,
                :context_html, :approach_html, :approach_points_json, :solution_json,
                :results_json, :contents_json, :disclaimer, :seo_title, UTC_TIMESTAMP(), UTC_TIMESTAMP()
             )
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                title = VALUES(title),
                sector = VALUES(sector),
                summary = VALUES(summary),
                challenge_html = VALUES(challenge_html),
                context_html = VALUES(context_html),
                approach_html = VALUES(approach_html),
                approach_points_json = VALUES(approach_points_json),
                solution_json = VALUES(solution_json),
                results_json = VALUES(results_json),
                contents_json = VALUES(contents_json),
                disclaimer = VALUES(disclaimer),
                seo_title = VALUES(seo_title),
                updated_at = UTC_TIMESTAMP()',
            $params,
        );
    }
}
