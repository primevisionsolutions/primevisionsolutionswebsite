<?php

declare(strict_types=1);

namespace App\Dashboard\Contract;

use App\Core\Security\AccountRole;

/**
 * Décrit une entrée de la navigation latérale du tableau de bord.
 */
final readonly class MenuEntry
{
    public function __construct(
        public string $labelKey,
        public string $routeName,
        public AccountRole $role,
        public string $icon,
        public ?string $badgeKey = null,
        public int $badgeCount = 0,
        public bool $isActive = false,
    ) {
    }
}
