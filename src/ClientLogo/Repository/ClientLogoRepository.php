<?php

declare(strict_types=1);

namespace App\ClientLogo\Repository;

use App\ClientLogo\Contract\ClientLogoReaderInterface;
use App\ClientLogo\Contract\ClientLogoStatsInterface;
use App\ClientLogo\Entity\ClientLogo;
use App\Core\Database\Database;

/**
 * Accède aux logos clients en base de données et expose leur lecture et compteur visibles.
 */
final class ClientLogoRepository implements ClientLogoStatsInterface, ClientLogoReaderInterface
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function findById(int $id): ?ClientLogo
    {
        $row = $this->database->fetchOne(
            'SELECT id, name, logo_media_id, website_url, sort_order, is_visible, version, created_at, updated_at
             FROM client_logo WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function countVisible(): int
    {
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM client_logo WHERE is_visible = 1');

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return list<ClientLogo>
     */
    public function listVisible(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, name, logo_media_id, website_url, sort_order, is_visible, version, created_at, updated_at
             FROM client_logo
             WHERE is_visible = 1 AND logo_media_id IS NOT NULL
             ORDER BY sort_order ASC, name ASC, id DESC',
        );

        return array_map(fn (array $row): ClientLogo => $this->hydrate($row), $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function paginate(string $status, string $search, int $page, int $perPage): array
    {
        [$where, $params] = $this->buildFilters($status, $search);
        $offset = max(0, ($page - 1) * $perPage);

        $sql = sprintf(
            'SELECT id, name, logo_media_id, website_url, sort_order, is_visible
             FROM client_logo
             %s
             ORDER BY sort_order ASC, name ASC, id DESC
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
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM client_logo ' . $where, $params);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(array $data): int
    {
        $this->database->execute(
            'INSERT INTO client_logo (
                name, logo_media_id, website_url, sort_order, is_visible, version, created_at, updated_at
             ) VALUES (
                :name, :logo_media_id, :website_url, :sort_order, :is_visible, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()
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
            'UPDATE client_logo SET
                name = :name,
                logo_media_id = :logo_media_id,
                website_url = :website_url,
                sort_order = :sort_order,
                is_visible = :is_visible,
                version = version + 1,
                updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND version = :expected_version',
            $data,
        );

        return $affected === 1;
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM client_logo WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(string $status, string $search): array
    {
        $clauses = [];
        $params = [];
        if ($status === 'visible') {
            $clauses[] = 'is_visible = 1';
        } elseif ($status === 'hidden') {
            $clauses[] = 'is_visible = 0';
        }
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';
            $clauses[] = "(name LIKE :q_name ESCAPE '\\\\' OR website_url LIKE :q_url ESCAPE '\\\\')";
            $params['q_name'] = $like;
            $params['q_url'] = $like;
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $params];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): ClientLogo
    {
        return new ClientLogo(
            id: (int) $row['id'],
            name: (string) $row['name'],
            logoMediaId: $row['logo_media_id'] !== null ? (int) $row['logo_media_id'] : null,
            websiteUrl: $row['website_url'] !== null ? (string) $row['website_url'] : null,
            sortOrder: (int) ($row['sort_order'] ?? 0),
            isVisible: (int) ($row['is_visible'] ?? 1) === 1,
            version: (int) ($row['version'] ?? 1),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
