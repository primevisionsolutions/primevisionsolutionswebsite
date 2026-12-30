<?php

declare(strict_types=1);

namespace App\ClientLogo\Entity;

/**
 * Représente un logo client affiché sur la page d'accueil.
 */
final readonly class ClientLogo
{
    public function __construct(
        public int $id,
        public string $name,
        public ?int $logoMediaId,
        public ?string $websiteUrl,
        public int $sortOrder,
        public bool $isVisible,
        public int $version,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
