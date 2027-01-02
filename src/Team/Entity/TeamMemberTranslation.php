<?php

declare(strict_types=1);

namespace App\Team\Entity;

/**
 * Représente le rôle et la biographie traduits d'un membre de l'équipe.
 */
final readonly class TeamMemberTranslation
{
    public function __construct(
        public int $teamMemberId,
        public string $locale,
        public string $roleTitle,
        public string $bio,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
