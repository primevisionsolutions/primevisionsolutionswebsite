<?php

declare(strict_types=1);

namespace App\Seo\Repository;

use App\Core\Database\Database;
use App\Seo\Entity\Redirect;

/**
 * Accède aux règles de redirection stockées dans la table redirect.
 */
final class RedirectRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function findByFromPath(string $fromPath): ?Redirect
    {
        $row = $this->database->fetchOne(
            'SELECT id, from_path, to_path, status_code, created_at, updated_at
             FROM redirect WHERE from_path = :from_path LIMIT 1',
            ['from_path' => $fromPath],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function deleteByFromPath(string $fromPath): void
    {
        $this->database->execute(
            'DELETE FROM redirect WHERE from_path = :from_path',
            ['from_path' => $fromPath],
        );
    }

    public function repointToPath(string $oldToPath, string $newToPath): void
    {
        $this->database->execute(
            'UPDATE redirect SET to_path = :new_to_path, updated_at = UTC_TIMESTAMP()
             WHERE to_path = :old_to_path',
            [
                'old_to_path' => $oldToPath,
                'new_to_path' => $newToPath,
            ],
        );
    }

    public function upsert(string $fromPath, string $toPath, int $statusCode = 301): void
    {
        $this->database->execute(
            'INSERT INTO redirect (from_path, to_path, status_code, created_at, updated_at)
             VALUES (:from_path, :to_path, :status_code, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                to_path = VALUES(to_path),
                status_code = VALUES(status_code),
                updated_at = UTC_TIMESTAMP()',
            [
                'from_path' => $fromPath,
                'to_path' => $toPath,
                'status_code' => $statusCode,
            ],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Redirect
    {
        return new Redirect(
            id: (int) $row['id'],
            fromPath: (string) $row['from_path'],
            toPath: (string) $row['to_path'],
            statusCode: (int) $row['status_code'],
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
