<?php

declare(strict_types=1);

namespace App\Page\Entity;

use App\Shared\Enum\PublicationStatus;

/**
 * Représente les données communes d'une page ajoutée depuis le tableau de bord.
 */
final readonly class CustomPage
{
    public function __construct(
        public int $id,
        public string $slug,
        public PublicationStatus $status,
        public ?string $publishedAt,
        public bool $isIndexable,
        public bool $everPublished,
        public int $version,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
