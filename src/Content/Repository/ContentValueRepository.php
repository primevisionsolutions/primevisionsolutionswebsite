<?php

declare(strict_types=1);

namespace App\Content\Repository;

use App\Content\Entity\ContentValue;
use App\Core\Database\Database;

/**
 * Charge et enregistre les valeurs modifiables dans la table content_value.
 */
final class ContentValueRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * Charge toutes les valeurs d'une page en une seule requête.
     *
     * @return array<string, array<string, mixed>> indexé par [content_key][locale]
     */
    public function findByPage(string $page): array
    {
        $escapedPrefix = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $page) . '.%';
        $rows = $this->database->fetchAll(
            "SELECT id, content_key, locale, value, updated_by, created_at, updated_at
             FROM content_value WHERE content_key LIKE :prefix ESCAPE '\\\\'",
            ['prefix' => $escapedPrefix],
        );

        $grouped = [];
        foreach ($rows as $row) {
            $item = $this->hydrate($row);
            $grouped[$item->contentKey][$item->locale] = $item->value;
        }

        return $grouped;
    }

    public function findOne(string $contentKey, string $locale): ?ContentValue
    {
        $row = $this->database->fetchOne(
            'SELECT id, content_key, locale, value, updated_by, created_at, updated_at
             FROM content_value
             WHERE content_key = :content_key AND locale = :locale
             LIMIT 1',
            [
                'content_key' => $contentKey,
                'locale' => strtolower(trim($locale)),
            ],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function upsert(string $contentKey, string $locale, mixed $value, ?int $updatedBy = null): void
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->database->execute(
            'INSERT INTO content_value (content_key, locale, value, updated_by, created_at, updated_at)
             VALUES (:content_key, :locale, :value, :updated_by, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                value = VALUES(value),
                updated_by = VALUES(updated_by),
                updated_at = UTC_TIMESTAMP()',
            [
                'content_key' => $contentKey,
                'locale' => strtolower(trim($locale)),
                'value' => $encoded,
                'updated_by' => $updatedBy,
            ],
        );
    }

    public function delete(string $contentKey, string $locale): void
    {
        $this->database->execute(
            'DELETE FROM content_value WHERE content_key = :content_key AND locale = :locale',
            [
                'content_key' => $contentKey,
                'locale' => strtolower(trim($locale)),
            ],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): ContentValue
    {
        $decoded = json_decode((string) $row['value'], true);

        return new ContentValue(
            id: (int) $row['id'],
            contentKey: (string) $row['content_key'],
            locale: (string) $row['locale'],
            value: $decoded,
            updatedBy: $row['updated_by'] !== null ? (int) $row['updated_by'] : null,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
