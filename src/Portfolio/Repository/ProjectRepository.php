<?php

declare(strict_types=1);

namespace App\Portfolio\Repository;

use App\Core\Database\Database;
use App\Portfolio\Entity\Project;

/**
 * Accède aux données communes des réalisations en base de données.
 */
final class ProjectRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly ProjectHydrator $hydrator,
    ) {
    }

    public function findById(int $id): ?Project
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, kind, service_code, year, position, status, published_at,
                    cover_media_id, gallery_json, demo_key, technologies_json,
                    related_article_ids, related_project_ids, is_indexable,
                    ever_published, version, created_at, updated_at
             FROM project WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrator->hydrateProject($row) : null;
    }

    public function findBySlug(string $slug): ?Project
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, kind, service_code, year, position, status, published_at,
                    cover_media_id, gallery_json, demo_key, technologies_json,
                    related_article_ids, related_project_ids, is_indexable,
                    ever_published, version, created_at, updated_at
             FROM project WHERE slug = :slug LIMIT 1',
            ['slug' => $slug],
        );

        return $row !== null ? $this->hydrator->hydrateProject($row) : null;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM project WHERE slug = :slug';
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
    public function paginate(string $status, string $search, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildFilters($status, $search);
        $offset = max(0, ($page - 1) * $perPage);

        $sql = sprintf(
            'SELECT p.id, p.slug, p.kind, p.service_code, p.status, p.published_at, p.position,
                    COALESCE(NULLIF(t.name, \'\'), NULLIF(t.title, \'\'), p.slug) AS display_title
             FROM project p
             LEFT JOIN project_translation t ON t.project_id = p.id AND t.locale = \'fr\'
             %s
             ORDER BY p.position ASC, COALESCE(p.published_at, p.updated_at) DESC, p.id DESC
             LIMIT %d OFFSET %d',
            $where,
            $perPage,
            $offset,
        );

        return $this->database->fetchAll($sql, $params);
    }

    public function countFiltered(string $status, string $search): int
    {
        [$where, $params] = $this->buildFilters($status, $search);
        $row = $this->database->fetchOne(
            'SELECT COUNT(*) AS total
             FROM project p
             LEFT JOIN project_translation t ON t.project_id = p.id AND t.locale = \'fr\'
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
            sprintf('SELECT id FROM project WHERE id IN (%s)', implode(', ', $placeholders)),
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
        $sql = 'SELECT p.id, COALESCE(NULLIF(t.name, \'\'), NULLIF(t.title, \'\'), p.slug) AS title
                FROM project p
                LEFT JOIN project_translation t ON t.project_id = p.id AND t.locale = \'fr\'';
        $params = [];
        if ($excludeId !== null) {
            $sql .= ' WHERE p.id <> :exclude_id';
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
            'INSERT INTO project (
                slug, kind, service_code, year, position, status, published_at,
                cover_media_id, gallery_json, demo_key, technologies_json,
                related_article_ids, related_project_ids, is_indexable,
                ever_published, version, created_at, updated_at
             ) VALUES (
                :slug, :kind, :service_code, :year, :position, :status, :published_at,
                :cover_media_id, :gallery_json, :demo_key, :technologies_json,
                :related_article_ids, :related_project_ids, :is_indexable,
                :ever_published, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
             )',
            $data,
        );

        return $this->database->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateWithVersion(int $id, int $expectedVersion, array $data): bool
    {
        $data['id'] = $id;
        $data['expected_version'] = $expectedVersion;
        $affected = $this->database->execute(
            'UPDATE project SET
                slug = :slug,
                kind = :kind,
                service_code = :service_code,
                year = :year,
                position = :position,
                status = :status,
                published_at = :published_at,
                cover_media_id = :cover_media_id,
                gallery_json = :gallery_json,
                demo_key = :demo_key,
                technologies_json = :technologies_json,
                related_article_ids = :related_article_ids,
                related_project_ids = :related_project_ids,
                is_indexable = :is_indexable,
                ever_published = :ever_published,
                version = version + 1,
                updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            $data,
        );

        return $affected === 1;
    }

    public function bumpVersion(int $id, int $expectedVersion): bool
    {
        $affected = $this->database->execute(
            'UPDATE project SET version = version + 1, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            ['id' => $id, 'expected_version' => $expectedVersion],
        );

        return $affected === 1;
    }

    /**
     * Renseigne related_article_ids seulement si la liste est vide, sans modifier d'autre champ que version et updated_at.
     *
     * @param list<int> $articleIds
     */
    public function linkArticlesIfEmpty(string $slug, array $articleIds): bool
    {
        $affected = $this->database->execute(
            "UPDATE project
             SET related_article_ids = :ids, version = version + 1, updated_at = UTC_TIMESTAMP()
             WHERE slug = :slug
               AND (related_article_ids IS NULL OR TRIM(related_article_ids) IN ('', '[]'))",
            ['slug' => $slug, 'ids' => json_encode($articleIds, JSON_THROW_ON_ERROR)],
        );

        return $affected === 1;
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM project WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(string $status, string $search): array
    {
        $clauses = [];
        $params = [];
        if ($status === 'draft') {
            $clauses[] = "p.status = 'draft'";
        } elseif ($status === 'published') {
            $clauses[] = "p.status = 'published' AND p.published_at IS NOT NULL AND p.published_at <= UTC_TIMESTAMP()";
        } elseif ($status === 'scheduled') {
            $clauses[] = "p.status = 'published' AND p.published_at IS NOT NULL AND p.published_at > UTC_TIMESTAMP()";
        }
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';
            $clauses[] = "(t.name LIKE :q_name ESCAPE '\\\\' OR t.title LIKE :q_title ESCAPE '\\\\' OR p.slug LIKE :q_slug ESCAPE '\\\\')";
            $params['q_name'] = $like;
            $params['q_title'] = $like;
            $params['q_slug'] = $like;
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $params];
    }
}
