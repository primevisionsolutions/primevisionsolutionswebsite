<?php

declare(strict_types=1);

namespace App\Account\Dto;

use App\Core\Security\AccountRole;

/**
 * Données validées pour la création ou la mise à jour d'un compte d'administration.
 */
final readonly class AccountInput
{
    public function __construct(
        public string $displayName,
        public string $email,
        public AccountRole $role,
        public bool $isActive,
        public ?string $password,
    ) {
    }
}
