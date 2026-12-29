<?php

declare(strict_types=1);

namespace App\Settings\Repository;

use App\Core\Database\Database;
use App\Settings\Entity\Setting;

/**
 * Lit et écrit les réglages du site dans la table setting (valeurs JSON entières).
 */
final class SettingRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * @return array<string, Setting>
     */
    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, setting_key, value, created_at, updated_at FROM setting',
        );

        $settings = [];
        foreach ($rows as $row) {
            $setting = $this->hydrate($row);
            $settings[$setting->settingKey] = $setting;
        }

        return $settings;
    }

    public function upsert(string $key, string|bool $value): void
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->database->execute(
            'INSERT INTO setting (setting_key, value, created_at, updated_at)
             VALUES (:setting_key, :value, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                value = VALUES(value),
                updated_at = UTC_TIMESTAMP()',
            [
                'setting_key' => $key,
                'value' => $encoded,
            ],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Setting
    {
        $decoded = json_decode((string) $row['value'], true);
        $value = is_bool($decoded) ? $decoded : (string) ($decoded ?? '');

        return new Setting(
            id: (int) $row['id'],
            settingKey: (string) $row['setting_key'],
            value: $value,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
