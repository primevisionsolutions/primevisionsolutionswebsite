<?php

declare(strict_types=1);

namespace App\Team\Dto;

/**
 * Transporte les données saisies dans le formulaire d'un membre de l'équipe.
 */
final readonly class TeamMemberInput
{
    public function __construct(
        public string $locale,
        public string $action,
        public int $version,
        public string $fullName,
        public string $slug,
        public ?int $photoMediaId,
        public string $photoAlt,
        public int $sortOrder,
        public string $sortOrderInput,
        public bool $isVisible,
        public string $roleTitle,
        public string $bio,
    ) {
    }
}
