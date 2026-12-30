<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Blog\Entity\Article;
use App\Core\Database\Database;

/**
 * Accède aux données communes des articles en base de données.
 */
final class ArticleRepository implements ArticleChoiceProviderInterface
{
    public function __construct(
        private readonly Database $database,
        private readonly ArticleHydrator $hydrator,
    ) {
    }

    public function findById(int $id): ?Article
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, topic, status, published_at, cover_media_id, service_code,
                    author_id, related_article_ids, is_indexable, ever_published,
                    reading_minutes, version, created_at, updated_at
             FROM article WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrator->hydrateArticle($row) : null;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM article WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        return $this->database->fetchOne($sql . ' LIMIT 1', $params) !== null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function paginate(string $status, string $topic, string $search, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildFilters($status, $topic, $search);
        $offset = max(0, ($page - 1) * $perPage);

        $sql = sprintf(
            'SELECT a.id, a.slug, a.topic, a.status, a.published_at, a.updated_at, a.reading_minutes,
                    COALESCE(t.title, a.slug) AS title
             FROM article a
             LEFT JOIN article_translation t ON t.article_id = a.id AND t.locale = \'fr\'
             %s
             ORDER BY COALESCE(a.published_at, a.updated_at) DESC, a.id DESC
             LIMIT %d OFFSET %d',
            $where,
            $perPage,
            $offset,
        );

        return $this->database->fetchAll($sql, $params);
    }

    public function countFiltered(string $status, string $topic, string $search): int
    {
        [$where, $params] = $this->buildFilters($status, $topic, $search);
        $row = $this->database->fetchOne(
            'SELECT COUNT(*) AS total
             FROM article a
             LEFT JOIN article_translation t ON t.article_id = a.id AND t.locale = \'fr\'
             ' . $where,
            $params,
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    public function filterExistingIds(array $ids, ?int $excludeId = null, int $limit = 3): array
    {
        $clean = array_values(array_unique(array_filter(
            $ids,
            static fn (int $id): bool => $id > 0 && ($excludeId === null || $id !== $excludeId),
        )));
        if ($clean === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($clean as $index => $id) {
            $key = 'id_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $rows = $this->database->fetchAll(
            sprintf('SELECT id FROM article WHERE id IN (%s)', implode(', ', $placeholders)),
            $params,
        );
        $existingMap = [];
        foreach ($rows as $row) {
            $existingMap[(int) $row['id']] = true;
        }

        $result = [];
        foreach ($clean as $id) {
            if (isset($existingMap[$id])) {
                $result[] = $id;
            }
            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    public function listChoices(?int $excludeId = null): array
    {
        $sql = 'SELECT a.id, COALESCE(NULLIF(t.title, \'\'), a.slug) AS title
                FROM article a
                LEFT JOIN article_translation t ON t.article_id = a.id AND t.locale = \'fr\'';
        $params = [];
        if ($excludeId !== null) {
            $sql .= ' WHERE a.id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $rows = $this->database->fetchAll($sql . ' ORDER BY title ASC LIMIT 200', $params);

        return array_map(
            static fn (array $r): array => ['id' => (int) $r['id'], 'title' => (string) $r['title']],
            $rows,
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(array $data): int
    {
        $this->database->execute(
            'INSERT INTO article (
                slug, topic, status, published_at, cover_media_id, service_code,
                author_id, related_article_ids, is_indexable, ever_published,
                reading_minutes, version, created_at, updated_at
             ) VALUES (
                :slug, :topic, :status, :published_at, :cover_media_id, :service_code,
                :author_id, :related_article_ids, :is_indexable, :ever_published,
                :reading_minutes, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
             )',
            $data,
        );

        return $this->database->lastInsertId();
    }

    /**
     * Retourne false si la version en base a changé entre-temps (conflit d'édition).
     *
     * @param array<string, mixed> $data
     */
    public function updateWithVersion(int $id, int $expectedVersion, array $data): bool
    {
        $params = $data;
        $params['id'] = $id;
        $params['expected_version'] = $expectedVersion;

        $affected = $this->database->execute(
            'UPDATE article SET
                slug = :slug,
                topic = :topic,
                status = :status,
                published_at = :published_at,
                cover_media_id = :cover_media_id,
                service_code = :service_code,
                author_id = :author_id,
                related_article_ids = :related_article_ids,
                is_indexable = :is_indexable,
                ever_published = :ever_published,
                reading_minutes = :reading_minutes,
                version = version + 1,
                updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            $params,
        );

        return $affected === 1;
    }

    public function bumpVersion(int $id, int $expectedVersion): bool
    {
        $affected = $this->database->execute(
            'UPDATE article SET version = version + 1, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            ['id' => $id, 'expected_version' => $expectedVersion],
        );

        return $affected === 1;
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM article WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(string $status, string $topic, string $search): array
    {
        $clauses = [];
        $params = [];

        if ($status === 'draft') {
            $clauses[] = "a.status = 'draft'";
        } elseif ($status === 'scheduled') {
            $clauses[] = "a.status = 'published' AND a.published_at IS NOT NULL AND a.published_at > UTC_TIMESTAMP()";
        } elseif ($status === 'published') {
            $clauses[] = "a.status = 'published' AND a.published_at IS NOT NULL AND a.published_at <= UTC_TIMESTAMP()";
        }

        if ($topic !== '') {
            $clauses[] = 'a.topic = :topic';
            $params['topic'] = $topic;
        }

        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $pattern = '%' . $escaped . '%';
            $clauses[] = "(COALESCE(t.title, '') LIKE :q_title ESCAPE '!' OR a.slug LIKE :q_slug ESCAPE '!')";
            $params['q_title'] = $pattern;
            $params['q_slug'] = $pattern;
        }

        return [$clauses !== [] ? 'WHERE ' . implode(' AND ', $clauses) : '', $params];
    }
}
