<?php

declare(strict_types=1);

namespace App\Media\Repository;

use App\Core\Database\Database;
use App\Media\Entity\Media;

/**
 * Gère les métadonnées des images et leurs textes alternatifs en base de données.
 */
final class MediaRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function findById(int $id): ?Media
    {
        $row = $this->database->fetchOne(
            'SELECT id, path, mime, width, height, size, sha256, created_by, created_at, updated_at
             FROM media WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function findByPath(string $path): ?Media
    {
        $row = $this->database->fetchOne(
            'SELECT id, path, mime, width, height, size, sha256, created_by, created_at, updated_at
             FROM media WHERE path = :path LIMIT 1',
            ['path' => ltrim($path, '/')],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function findBySha256(string $sha256): ?Media
    {
        $row = $this->database->fetchOne(
            'SELECT id, path, mime, width, height, size, sha256, created_by, created_at, updated_at
             FROM media WHERE sha256 = :sha256 LIMIT 1',
            ['sha256' => $sha256],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    /**
     * @return list<Media>
     */
    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, path, mime, width, height, size, sha256, created_by, created_at, updated_at
             FROM media ORDER BY created_at DESC, id DESC',
        );

        return array_map(fn (array $row): Media => $this->hydrate($row), $rows);
    }

    public function insert(
        string $path,
        string $mime,
        int $width,
        int $height,
        int $size,
        string $sha256,
        ?int $createdBy = null,
    ): int {
        $this->database->execute(
            'INSERT INTO media (path, mime, width, height, size, sha256, created_by, created_at, updated_at)
             VALUES (:path, :mime, :width, :height, :size, :sha256, :created_by, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'path' => ltrim($path, '/'),
                'mime' => $mime,
                'width' => $width,
                'height' => $height,
                'size' => $size,
                'sha256' => $sha256,
                'created_by' => $createdBy,
            ],
        );

        return $this->database->lastInsertId();
    }

    public function upsertTranslation(int $mediaId, string $locale, string $alt): void
    {
        $this->database->execute(
            'INSERT INTO media_translation (media_id, locale, alt, created_at, updated_at)
             VALUES (:media_id, :locale, :alt, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                alt = VALUES(alt),
                updated_at = UTC_TIMESTAMP()',
            [
                'media_id' => $mediaId,
                'locale' => strtolower(trim($locale)),
                'alt' => $alt,
            ],
        );
    }

    public function findAlt(int $mediaId, string $locale): ?string
    {
        $row = $this->database->fetchOne(
            'SELECT alt FROM media_translation WHERE media_id = :media_id AND locale = :locale LIMIT 1',
            ['media_id' => $mediaId, 'locale' => strtolower(trim($locale))],
        );

        return $row !== null ? (string) $row['alt'] : null;
    }

    public function deleteTranslation(int $mediaId, string $locale): void
    {
        $this->database->execute(
            'DELETE FROM media_translation WHERE media_id = :media_id AND locale = :locale',
            ['media_id' => $mediaId, 'locale' => strtolower(trim($locale))],
        );
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM media_translation WHERE media_id = :media_id', ['media_id' => $id]);
        $this->database->execute('DELETE FROM media WHERE id = :id', ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Media
    {
        return new Media(
            id: (int) $row['id'],
            path: (string) $row['path'],
            mime: (string) $row['mime'],
            width: (int) $row['width'],
            height: (int) $row['height'],
            size: (int) $row['size'],
            sha256: (string) $row['sha256'],
            createdBy: $row['created_by'] !== null ? (int) $row['created_by'] : null,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
