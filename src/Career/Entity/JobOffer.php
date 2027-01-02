<?php

declare(strict_types=1);

namespace App\Career\Entity;

use App\Career\Enum\JobOfferStatus;

/**
 * Représente les données communes d'une offre d'emploi.
 */
final readonly class JobOffer
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $reference,
        public string $skills,
        public bool $isFeatured,
        public JobOfferStatus $status,
        public ?string $publishedAt,
        public bool $isIndexable,
        public bool $everPublished,
        public int $version,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
