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

    public function findBySlug(string $slug): ?Project
    {
        $row = $this->database->fetchOne(
            "SELECT id, slug, kind, service_code, year, position, status, published_at,
                    cover_media_id, gallery_json, demo_key, technologies_json,
                    related_article_ids, related_project_ids, is_indexable,
                    ever_published, version, created_at, updated_at
             FROM project
             WHERE slug = :slug
               AND status = 'published' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP()
             LIMIT 1",
            ['slug' => $slug],
        );

        return $row !== null ? $this->hydrator->hydrateProject($row) : null;
    }

    /**
     * Donne la traduction demandée de chaque projet avec repli champ par champ sur le français.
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
                 WHERE project_id IN (%s) AND locale IN (:locale, :fallback)",
                implode(', ', $placeholders),
            ),
            $params,
        );

        return $this->mergeTranslations($rows, $locale);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, ProjectTranslation>
     */
    private function mergeTranslations(array $rows, string $locale): array
    {
        $byLocale = [];
        foreach ($rows as $row) {
            $translation = $this->hydrator->hydrateTranslation($row);
            $byLocale[$translation->projectId][$translation->locale] = $translation;
        }

        $result = [];
        foreach ($byLocale as $projectId => $group) {
            $merged = $this->mergeProjectTranslation($group[$locale] ?? null, $group[self::FALLBACK_LOCALE] ?? null);
            if ($merged !== null && (trim($merged->title) !== '' || trim($merged->name) !== '')) {
                $result[$projectId] = $merged;
            }
        }

        return $result;
    }

    private function mergeProjectTranslation(
        ?ProjectTranslation $localized,
        ?ProjectTranslation $fallback,
    ): ?ProjectTranslation {
        if ($localized === null) {
            return $fallback;
        }
        if ($fallback === null || $localized->locale === $fallback->locale) {
            return $localized;
        }

        return new ProjectTranslation(
            projectId: $localized->projectId,
            locale: $localized->locale,
            name: $this->pickString($localized->name, $fallback->name),
            title: $this->pickString($localized->title, $fallback->title),
            sector: $this->pickString($localized->sector, $fallback->sector),
            duration: $this->pickString($localized->duration, $fallback->duration),
            summary: $this->pickString($localized->summary, $fallback->summary),
            cardText: $this->pickString($localized->cardText, $fallback->cardText),
            contextHtml: $this->pickString($localized->contextHtml, $fallback->contextHtml),
            approachHtml: $this->pickString($localized->approachHtml, $fallback->approachHtml),
            approachPoints: $localized->approachPoints !== [] ? $localized->approachPoints : $fallback->approachPoints,
            solution: $localized->solution !== [] ? $localized->solution : $fallback->solution,
            contents: $localized->contents !== [] ? $localized->contents : $fallback->contents,
            disclaimer: $this->pickString($localized->disclaimer, $fallback->disclaimer),
            seoTitle: $this->pickOptionalString($localized->seoTitle, $fallback->seoTitle),
            createdAt: $localized->createdAt,
            updatedAt: $localized->updatedAt,
        );
    }

    private function pickString(string $primary, string $fallback): string
    {
        return trim($primary) !== '' ? $primary : $fallback;
    }

    private function pickOptionalString(?string $primary, ?string $fallback): ?string
    {
        if ($primary !== null && trim($primary) !== '') {
            return $primary;
        }

        return ($fallback !== null && trim($fallback) !== '') ? $fallback : null;
    }
}
