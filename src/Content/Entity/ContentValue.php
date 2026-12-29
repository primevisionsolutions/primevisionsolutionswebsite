<?php

declare(strict_types=1);

namespace App\Content\Entity;

/**
 * Représente la valeur enregistrée en base pour une clé de contenu et une langue.
 */
final readonly class ContentValue
{
    public function __construct(
        public int $id,
        public string $contentKey,
        public string $locale,
        public mixed $value,
        public ?int $updatedBy,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
