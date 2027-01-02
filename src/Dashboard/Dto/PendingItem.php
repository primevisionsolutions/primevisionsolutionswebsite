<?php

declare(strict_types=1);

namespace App\Dashboard\Dto;

/**
 * Ligne affichée dans le bloc « À traiter » de l'accueil du dashboard.
 */
final readonly class PendingItem
{
    public function __construct(
        public string $kind,
        public int $id,
        public string $name,
        public string $subtitle,
        public string $statusLabelKey,
        public string $badgeTone,
        public string $createdAtUtc,
        public string $url,
        public bool $isNew,
    ) {
    }
}
