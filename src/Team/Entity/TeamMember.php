<?php

declare(strict_types=1);

namespace App\Team\Entity;

/**
 * Représente les données communes d'une fiche de l'équipe (linkedin_url volontairement non exposé).
 */
final readonly class TeamMember
{
    public function __construct(
        public int $id,
        public string $fullName,
        public string $slug,
        public ?int $photoMediaId,
        public int $sortOrder,
        public bool $isVisible,
        public bool $everPublished,
        public int $version,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
