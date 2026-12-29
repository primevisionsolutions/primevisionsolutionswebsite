<?php

declare(strict_types=1);

namespace App\Localization\Repository;

use App\Core\Database\Database;
use App\Localization\Entity\Locale;

/**
 * Gère la lecture et l'enregistrement des langues dans la table locale.
 */
final class LocaleRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * @return list<Locale>
     */
    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, code, label, is_default, is_active, is_indexable, position, created_at, updated_at
             FROM locale ORDER BY position ASC, code ASC',
        );

        return array_map(fn (array $row): Locale => $this->hydrate($row), $rows);
    }

    /**
     * @return list<Locale>
     */
    public function findActive(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, code, label, is_default, is_active, is_indexable, position, created_at, updated_at
             FROM locale WHERE is_active = 1 ORDER BY position ASC, code ASC',
        );

        return array_map(fn (array $row): Locale => $this->hydrate($row), $rows);
    }

    /**
     * @return list<Locale>
     */
    public function findIndexable(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, code, label, is_default, is_active, is_indexable, position, created_at, updated_at
             FROM locale WHERE is_active = 1 AND is_indexable = 1 ORDER BY position ASC, code ASC',
        );

        return array_map(fn (array $row): Locale => $this->hydrate($row), $rows);
    }

    public function findDefault(): ?Locale
    {
        $row = $this->database->fetchOne(
            'SELECT id, code, label, is_default, is_active, is_indexable, position, created_at, updated_at
             FROM locale WHERE is_default = 1 ORDER BY position ASC LIMIT 1',
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function findByCode(string $code): ?Locale
    {
        $row = $this->database->fetchOne(
            'SELECT id, code, label, is_default, is_active, is_indexable, position, created_at, updated_at
             FROM locale WHERE code = :code LIMIT 1',
            ['code' => strtolower(trim($code))],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function upsert(
        string $code,
        string $label,
        bool $isDefault,
        bool $isActive,
        bool $isIndexable,
        int $position,
    ): void {
        $this->database->execute(
            'INSERT INTO locale (code, label, is_default, is_active, is_indexable, position, created_at, updated_at)
             VALUES (:code, :label, :is_default, :is_active, :is_indexable, :position, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                label = VALUES(label),
                is_default = VALUES(is_default),
                is_active = VALUES(is_active),
                is_indexable = VALUES(is_indexable),
                position = VALUES(position),
                updated_at = UTC_TIMESTAMP()',
            [
                'code' => strtolower(trim($code)),
                'label' => $label,
                'is_default' => $isDefault,
                'is_active' => $isActive,
                'is_indexable' => $isIndexable,
                'position' => $position,
            ],
        );
    }

    public function insertIfMissing(
        string $code,
        string $label,
        bool $isDefault,
        bool $isActive,
        bool $isIndexable,
        int $position,
    ): bool {
        $normalized = strtolower(trim($code));
        if ($this->findByCode($normalized) !== null) {
            return false;
        }

        $this->database->execute(
            'INSERT INTO locale (code, label, is_default, is_active, is_indexable, position, created_at, updated_at)
             VALUES (:code, :label, :is_default, :is_active, :is_indexable, :position, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'code' => $normalized,
                'label' => $label,
                'is_default' => $isDefault,
                'is_active' => $isActive,
                'is_indexable' => $isIndexable,
                'position' => $position,
            ],
        );

        return true;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Locale
    {
        return new Locale(
            id: (int) $row['id'],
            code: (string) $row['code'],
            label: (string) $row['label'],
            isDefault: (bool) $row['is_default'],
            isActive: (bool) $row['is_active'],
            isIndexable: (bool) $row['is_indexable'],
            position: (int) $row['position'],
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
