<?php

declare(strict_types=1);

namespace App\Settings\Entity;

/**
 * Représente un réglage enregistré en base de données.
 */
final readonly class Setting
{
    public function __construct(
        public int $id,
        public string $settingKey,
        public string|bool $value,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
