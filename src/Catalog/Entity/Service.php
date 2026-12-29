<?php

declare(strict_types=1);

namespace App\Catalog\Entity;

/**
 * Représente un service proposé par l'agence.
 */
final readonly class Service
{
    public function __construct(
        public int $id,
        public string $code,
        public string $slug,
        public int $position,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
