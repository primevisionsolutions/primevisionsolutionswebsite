<?php

declare(strict_types=1);

namespace App\Portfolio\Repository;

use App\Core\Database\Database;
use App\Portfolio\Entity\Project;
use App\Portfolio\Entity\ProjectTranslation;

/**
 * Lit les réalisations en ligne pour les pages publiques.
 */
final class PublishedProjectRepository
{
    private const string FALLBACK_LOCALE = 'fr';

    public function __construct(
        private readonly Database $database,
        private readonly ProjectHydrator $hydrator,
    ) {
    }

    /**
     * Suit l'ordre d'affichage du dashboard, puis la date de mise en ligne, la plus récente d'abord.
     *
     * @return list<Project>
     */
    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            "SELECT id, slug, kind, service_code, year, position, status, published_at,
                    cover_media_id, gallery_json, demo_key, technologies_json,
                    related_article_ids, related_project_ids, is_indexable,
                    ever_published, version, created_at, updated_at
             FROM project
             WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP()
             ORDER BY position ASC, published_at DESC, id DESC",
        );

        return array_map($this->hydrator->hydrateProject(...), $rows);
    }

    /**
     * Donne la traduction demandée de chaque projet, ou la française si elle manque.
     *
     * @param list<int> $projectIds
     * @return array<int, ProjectTranslation>
     */
    public function findTranslations(array $projectIds, string $locale): array
    {
        if ($projectIds === []) {
            return [];
        }
        $params = ['locale' => $locale, 'fallback' => self::FALLBACK_LOCALE];
        $placeholders = [];
        foreach ($projectIds as $index => $projectId) {
            $placeholders[] = ':id_' . $index;
            $params['id_' . $index] = $projectId;
        }
        $rows = $this->database->fetchAll(
            sprintf(
                "SELECT project_id, locale, name, title, sector, duration, summary, card_text,
                        context_html, approach_html, approach_points_json, solution_json,
                        contents_json, disclaimer, seo_title, created_at, updated_at
                 FROM project_translation
                 WHERE project_id IN (%s) AND locale IN (:locale, :fallback)
                   AND (TRIM(title) <> '' OR TRIM(name) <> '')",
                implode(', ', $placeholders),
            ),
            $params,
        );

        $translations = [];
        foreach ($rows as $row) {
            $translation = $this->hydrator->hydrateTranslation($row);
            if (!isset($translations[$translation->projectId]) || $translation->locale === $locale) {
                $translations[$translation->projectId] = $translation;
            }
        }

        return $translations;
    }
}
