<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Entity\Article;
use App\Blog\Entity\ArticleTranslation;
use App\Blog\Enum\ArticleTopic;
use App\Shared\Enum\PublicationStatus;

/**
 * Transforme les lignes SQL de la table article et article_translation en entités typées.
 */
final class ArticleHydrator
{
    /**
     * @param array<string, mixed> $row
     */
    public function hydrateArticle(array $row): Article
    {
        $topic = ArticleTopic::tryFrom((string) ($row['topic'] ?? '')) ?? ArticleTopic::Web;
        $status = PublicationStatus::tryFrom((string) ($row['status'] ?? '')) ?? PublicationStatus::Draft;

        return new Article(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            topic: $topic,
            status: $status,
            publishedAt: $row['published_at'] !== null ? (string) $row['published_at'] : null,
            coverMediaId: $row['cover_media_id'] !== null ? (int) $row['cover_media_id'] : null,
            serviceCode: $row['service_code'] !== null && (string) $row['service_code'] !== '' ? (string) $row['service_code'] : null,
            authorId: $row['author_id'] !== null ? (int) $row['author_id'] : null,
            relatedArticleIds: $this->decodeIntList($row['related_article_ids'] ?? null),
            isIndexable: (int) ($row['is_indexable'] ?? 1) === 1,
            everPublished: (int) ($row['ever_published'] ?? 0) === 1,
            readingMinutes: max(1, (int) ($row['reading_minutes'] ?? 1)),
            version: max(1, (int) ($row['version'] ?? 1)),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    public function hydrateTranslation(array $row): ArticleTranslation
    {
        return new ArticleTranslation(
            articleId: (int) $row['article_id'],
            locale: (string) $row['locale'],
            title: (string) $row['title'],
            summary: (string) $row['summary'],
            bodyJson: (string) $row['body_json'],
            seoTitle: $row['seo_title'] !== null && (string) $row['seo_title'] !== '' ? (string) $row['seo_title'] : null,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * @return list<int>
     */
    private function decodeIntList(mixed $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $v): int => is_numeric($v) ? (int) $v : 0, $decoded),
            static fn (int $id): bool => $id > 0,
        )));
    }
}
