<?php

declare(strict_types=1);

namespace App\ClientLogo\Dto;

/**
 * Transporte les données saisies dans le formulaire d'un logo client.
 */
final readonly class ClientLogoInput
{
    public function __construct(
        public string $action,
        public int $version,
        public string $name,
        public ?int $logoMediaId,
        public string $websiteUrl,
        public int $sortOrder,
        public string $sortOrderInput,
        public bool $isVisible,
    ) {
    }
}
