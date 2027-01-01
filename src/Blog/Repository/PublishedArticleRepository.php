<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Entity\Article;
use App\Blog\Entity\ArticleTranslation;
use App\Core\Database\Database;

/**
 * Lit les articles en ligne pour la page publique du blog et résout les identifiants par slug.
 */
final class PublishedArticleRepository
{
    private const string FALLBACK_LOCALE = 'fr';

    public function __construct(
        private readonly Database $database,
        private readonly ArticleHydrator $hydrator,
    ) {
    }

    /**
     * Retourne les articles publiés dont la date est passée, du plus récent au plus ancien.
     *
     * @return list<Article>
     */
    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            "SELECT id, slug, topic, status, published_at, cover_media_id, service_code,
                    author_id, related_article_ids, is_indexable, ever_published,
                    reading_minutes, version, created_at, updated_at
             FROM article
             WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP()
             ORDER BY published_at DESC, id ASC",
        );

        return array_map($this->hydrator->hydrateArticle(...), $rows);
    }

    public function findBySlug(string $slug): ?Article
    {
        $row = $this->database->fetchOne(
            "SELECT id, slug, topic, status, published_at, cover_media_id, service_code,
                    author_id, related_article_ids, is_indexable, ever_published,
                    reading_minutes, version, created_at, updated_at
             FROM article
             WHERE slug = :slug
               AND status = 'published' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP()
             LIMIT 1",
            ['slug' => $slug],
        );

        return $row !== null ? $this->hydrator->hydrateArticle($row) : null;
    }

    /**
     * Donne la traduction demandée de chaque article avec repli champ par champ sur le français.
     *
     * @param list<int> $articleIds
     * @return array<int, ArticleTranslation>
     */
    public function findTranslations(array $articleIds, string $locale): array
    {
        if ($articleIds === []) {
            return [];
        }
        $params = ['locale' => $locale, 'fallback' => self::FALLBACK_LOCALE];
        $placeholders = [];
        foreach ($articleIds as $index => $articleId) {
            $placeholders[] = ':id_' . $index;
            $params['id_' . $index] = $articleId;
        }
        $rows = $this->database->fetchAll(
            sprintf(
                "SELECT article_id, locale, title, summary, body_json, seo_title, created_at, updated_at
                 FROM article_translation
                 WHERE article_id IN (%s) AND locale IN (:locale, :fallback)",
                implode(', ', $placeholders),
            ),
            $params,
        );

        return $this->mergeTranslations($rows, $locale);
    }

    /**
     * Retourne la correspondance slug => id pour tous les articles existants (publiés ou brouillons).
     *
     * @param list<string> $slugs
     * @return array<string, int>
     */
    public function findIdsBySlugs(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }
        $params = [];
        $placeholders = [];
        foreach (array_values($slugs) as $index => $slug) {
            $placeholders[] = ':slug_' . $index;
            $params['slug_' . $index] = $slug;
        }
        $rows = $this->database->fetchAll(
            sprintf(
                'SELECT id, slug FROM article WHERE slug IN (%s)',
                implode(', ', $placeholders),
            ),
            $params,
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['slug']] = (int) $row['id'];
        }

        return $map;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, ArticleTranslation>
     */
    private function mergeTranslations(array $rows, string $locale): array
    {
        $byLocale = [];
        foreach ($rows as $row) {
            $translation = $this->hydrator->hydrateTranslation($row);
            $byLocale[$translation->articleId][$translation->locale] = $translation;
        }

        $result = [];
        foreach ($byLocale as $articleId => $group) {
            $merged = $this->mergeOne($group[$locale] ?? null, $group[self::FALLBACK_LOCALE] ?? null);
            if ($merged !== null && trim($merged->title) !== '') {
                $result[$articleId] = $merged;
            }
        }

        return $result;
    }

    private function mergeOne(?ArticleTranslation $localized, ?ArticleTranslation $fallback): ?ArticleTranslation
    {
        if ($localized === null) {
            return $fallback;
        }
        if ($fallback === null) {
            return $localized;
        }

        return new ArticleTranslation(
            articleId: $localized->articleId,
            locale: $localized->locale,
            title: $this->pickText($localized->title, $fallback->title),
            summary: $this->pickText($localized->summary, $fallback->summary),
            bodyJson: $this->pickText($localized->bodyJson, $fallback->bodyJson),
            seoTitle: $this->pickNullable($localized->seoTitle, $fallback->seoTitle),
            createdAt: $localized->createdAt,
            updatedAt: $localized->updatedAt,
        );
    }

    private function pickText(string $primary, string $fallback): string
    {
        return trim($primary) !== '' ? $primary : $fallback;
    }

    private function pickNullable(?string $primary, ?string $fallback): ?string
    {
        return $primary !== null && trim($primary) !== '' ? $primary : $fallback;
    }
}
