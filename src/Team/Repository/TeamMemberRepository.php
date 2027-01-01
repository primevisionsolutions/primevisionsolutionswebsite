<?php

declare(strict_types=1);

namespace App\Team\Repository;

use App\Core\Database\Database;
use App\Team\Contract\TeamMemberProviderInterface;
use App\Team\Entity\TeamMember;

/**
 * Accède aux données communes des membres de l'équipe et fournit le sélecteur d'auteurs.
 */
final class TeamMemberRepository implements TeamMemberProviderInterface
{
    public function __construct(
        private readonly Database $database,
        private readonly TeamMemberHydrator $hydrator,
    ) {
    }

    public function findById(int $id): ?TeamMember
    {
        $row = $this->database->fetchOne(
            'SELECT id, full_name, slug, photo_media_id, sort_order, is_visible, ever_published,
                    version, created_at, updated_at
             FROM team_member WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrator->hydrateMember($row) : null;
    }

    public function exists(int $id): bool
    {
        return $this->database->fetchOne('SELECT id FROM team_member WHERE id = :id LIMIT 1', ['id' => $id]) !== null;
    }

    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM team_member WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        return $this->database->fetchOne($sql . ' LIMIT 1', $params) !== null;
    }

    public function countVisible(): int
    {
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM team_member WHERE is_visible = 1');

        return (int) ($row['total'] ?? 0);
    }

    public function findVisibleNameById(int $id): ?string
    {
        $row = $this->database->fetchOne(
            'SELECT full_name FROM team_member WHERE id = :id AND is_visible = 1 LIMIT 1',
            ['id' => $id],
        );
        $name = trim((string) ($row['full_name'] ?? ''));

        return $name !== '' ? $name : null;
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function listChoices(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, full_name FROM team_member ORDER BY sort_order ASC, full_name ASC LIMIT 200',
        );

        return array_map(
            static fn (array $r): array => ['id' => (int) $r['id'], 'name' => (string) $r['full_name']],
            $rows,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function paginate(string $status, string $search, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildFilters($status, $search);
        $offset = max(0, ($page - 1) * $perPage);

        $sql = sprintf(
            "SELECT m.id, m.full_name, m.slug, m.sort_order, m.is_visible,
                    COALESCE(t.role_title, '') AS role_title,
                    (SELECT COUNT(*) FROM article a WHERE a.author_id = m.id) AS article_count
             FROM team_member m
             LEFT JOIN team_member_translation t ON t.team_member_id = m.id AND t.locale = 'fr'
             %s
             ORDER BY m.sort_order ASC, m.full_name ASC, m.id DESC
             LIMIT %d OFFSET %d",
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
            "SELECT COUNT(*) AS total
             FROM team_member m
             LEFT JOIN team_member_translation t ON t.team_member_id = m.id AND t.locale = 'fr'
             " . $where,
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
            'INSERT INTO team_member (
                full_name, slug, photo_media_id, sort_order, is_visible, ever_published,
                version, created_at, updated_at
             ) VALUES (
                :full_name, :slug, :photo_media_id, :sort_order, :is_visible, :ever_published,
                1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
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
            'UPDATE team_member SET
                full_name = :full_name,
                slug = :slug,
                photo_media_id = :photo_media_id,
                sort_order = :sort_order,
                is_visible = :is_visible,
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
            'UPDATE team_member SET version = version + 1, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            ['id' => $id, 'expected_version' => $expectedVersion],
        );

        return $affected === 1;
    }

    public function deleteDetachingArticles(int $id): void
    {
        $this->database->execute('UPDATE article SET author_id = NULL WHERE author_id = :id', ['id' => $id]);
        $this->database->execute('DELETE FROM team_member WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(string $status, string $search): array
    {
        $clauses = [];
        $params = [];
        if ($status === 'visible') {
            $clauses[] = 'm.is_visible = 1';
        } elseif ($status === 'hidden') {
            $clauses[] = 'm.is_visible = 0';
        }
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';
            $clauses[] = "(m.full_name LIKE :q_name ESCAPE '\\\\' OR t.role_title LIKE :q_role ESCAPE '\\\\' OR m.slug LIKE :q_slug ESCAPE '\\\\')";
            $params['q_name'] = $like;
            $params['q_role'] = $like;
            $params['q_slug'] = $like;
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $params];
    }
}
