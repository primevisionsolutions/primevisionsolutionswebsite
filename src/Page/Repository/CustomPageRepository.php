<?php

declare(strict_types=1);

namespace App\Page\Repository;

use App\Core\Database\Database;
use App\Page\Entity\CustomPage;

/**
 * Accède aux données communes des pages ajoutées en base de données.
 */
final class CustomPageRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly CustomPageHydrator $hydrator,
    ) {
    }

    public function findById(int $id): ?CustomPage
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, status, published_at, is_indexable, ever_published, version, created_at, updated_at
             FROM custom_page WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrator->hydratePage($row) : null;
    }

    public function findBySlug(string $slug): ?CustomPage
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, status, published_at, is_indexable, ever_published, version, created_at, updated_at
             FROM custom_page WHERE slug = :slug LIMIT 1',
            ['slug' => $slug],
        );

        return $row !== null ? $this->hydrator->hydratePage($row) : null;
    }

    /**
     * @return list<CustomPage>
     */
    public function findOnlineIndexable(): array
    {
        $rows = $this->database->fetchAll(
            "SELECT id, slug, status, published_at, is_indexable, ever_published, version, created_at, updated_at
             FROM custom_page
             WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP() AND is_indexable = 1
             ORDER BY slug ASC",
        );

        return array_map($this->hydrator->hydratePage(...), $rows);
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM custom_page WHERE slug = :slug';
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
    public function findAllWithFrenchTitle(): array
    {
        return $this->database->fetchAll(
            "SELECT p.id, p.slug, p.status, p.published_at, p.updated_at,
                    COALESCE(NULLIF(t.title, ''), p.slug) AS title
             FROM custom_page p
             LEFT JOIN custom_page_translation t ON t.custom_page_id = p.id AND t.locale = 'fr'
             ORDER BY title ASC, p.id DESC",
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(array $data): int
    {
        $this->database->execute(
            'INSERT INTO custom_page (
                slug, status, published_at, is_indexable, ever_published, version, created_at, updated_at
             ) VALUES (
                :slug, :status, :published_at, :is_indexable, :ever_published, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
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
            'UPDATE custom_page SET
                slug = :slug,
                status = :status,
                published_at = :published_at,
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
            'UPDATE custom_page SET version = version + 1, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            ['id' => $id, 'expected_version' => $expectedVersion],
        );

        return $affected === 1;
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM custom_page WHERE id = :id', ['id' => $id]);
    }
}
