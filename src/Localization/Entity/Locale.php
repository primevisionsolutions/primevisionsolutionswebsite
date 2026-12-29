<?php

declare(strict_types=1);

namespace App\Localization\Entity;

/**
 * Représente une langue gérée par le site.
 */
final readonly class Locale
{
    public function __construct(
        public int $id,
        public string $code,
        public string $label,
        public bool $isDefault,
        public bool $isActive,
        public bool $isIndexable,
        public int $position,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
