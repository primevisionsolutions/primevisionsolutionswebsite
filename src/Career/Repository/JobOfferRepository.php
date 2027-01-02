<?php

declare(strict_types=1);

namespace App\Career\Repository;

use App\Career\Entity\JobOffer;
use App\Core\Database\Database;

/**
 * Accède aux données communes des offres d'emploi en base de données.
 */
final class JobOfferRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly JobOfferHydrator $hydrator,
    ) {
    }

    public function findById(int $id): ?JobOffer
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, reference, skills, is_featured, status, published_at,
                    is_indexable, ever_published, version, created_at, updated_at
             FROM job_offer WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrator->hydrateOffer($row) : null;
    }

    public function findBySlug(string $slug): ?JobOffer
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, reference, skills, is_featured, status, published_at,
                    is_indexable, ever_published, version, created_at, updated_at
             FROM job_offer WHERE slug = :slug LIMIT 1',
            ['slug' => $slug],
        );

        return $row !== null ? $this->hydrator->hydrateOffer($row) : null;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM job_offer WHERE slug = :slug';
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
            'SELECT o.id, o.slug, o.reference, o.status, o.published_at, o.is_featured,
                    COALESCE(NULLIF(t.title, \'\'), o.slug) AS title,
                    COALESCE(t.department, \'\') AS department,
                    COALESCE(t.contract_type, \'\') AS contract_type,
                    COALESCE(t.work_hours, \'\') AS work_hours
             FROM job_offer o
             LEFT JOIN job_offer_translation t ON t.job_offer_id = o.id AND t.locale = \'fr\'
             %s
             ORDER BY o.is_featured DESC, COALESCE(o.published_at, o.updated_at) DESC, o.id DESC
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
             FROM job_offer o
             LEFT JOIN job_offer_translation t ON t.job_offer_id = o.id AND t.locale = \'fr\'
             ' . $where,
            $params,
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(array $data): int
    {
        $this->database->execute(
            'INSERT INTO job_offer (
                slug, reference, skills, is_featured, status, published_at,
                is_indexable, ever_published, version, created_at, updated_at
             ) VALUES (
                :slug, :reference, :skills, :is_featured, :status, :published_at,
                :is_indexable, :ever_published, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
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
            'UPDATE job_offer SET
                slug = :slug,
                reference = :reference,
                skills = :skills,
                is_featured = :is_featured,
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
            'UPDATE job_offer SET version = version + 1, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            ['id' => $id, 'expected_version' => $expectedVersion],
        );

        return $affected === 1;
    }

    public function deleteDetachingApplications(int $id): void
    {
        $this->database->execute('UPDATE job_application SET offer_id = NULL WHERE offer_id = :id', ['id' => $id]);
        $this->database->execute('DELETE FROM job_offer WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(string $status, string $search): array
    {
        $clauses = [];
        $params = [];
        if ($status === 'draft') {
            $clauses[] = "o.status = 'draft'";
        } elseif ($status === 'closed') {
            $clauses[] = "o.status = 'closed'";
        } elseif ($status === 'published') {
            $clauses[] = "o.status = 'published' AND o.published_at IS NOT NULL AND o.published_at <= UTC_TIMESTAMP()";
        } elseif ($status === 'scheduled') {
            $clauses[] = "o.status = 'published' AND o.published_at IS NOT NULL AND o.published_at > UTC_TIMESTAMP()";
        }
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';
            $clauses[] = "(t.title LIKE :q_title ESCAPE '\\\\' OR t.department LIKE :q_dept ESCAPE '\\\\' OR o.reference LIKE :q_ref ESCAPE '\\\\' OR o.slug LIKE :q_slug ESCAPE '\\\\')";
            $params['q_title'] = $like;
            $params['q_dept'] = $like;
            $params['q_ref'] = $like;
            $params['q_slug'] = $like;
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $params];
    }
}
