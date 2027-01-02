<?php

declare(strict_types=1);

namespace App\Account\Entity;

use App\Core\Security\AccountRole;

/**
 * Représente un compte d'administration stocké dans la table account.
 */
class Account
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly string $displayName,
        public readonly string $passwordHash,
        public readonly AccountRole $role,
        public readonly ?string $totpSecret,
        public readonly ?int $totpLastStep,
        public readonly bool $isActive,
        public readonly ?string $lastLoginAt,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }

    public function hasTotp(): bool
    {
        return $this->totpSecret !== null && $this->totpSecret !== '';
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->displayName)) ?: [];
        $initials = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
            if (mb_strlen($initials, 'UTF-8') >= 2) {
                break;
            }
        }

        if ($initials !== '') {
            return $initials;
        }

        return mb_strtoupper(mb_substr($this->email, 0, 2, 'UTF-8'), 'UTF-8');
    }
}
