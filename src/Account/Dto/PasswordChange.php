<?php

declare(strict_types=1);

namespace App\Account\Dto;

/**
 * Transporte les champs d'une demande de changement de mot de passe (jamais journalisés ni réaffichés).
 */
final readonly class PasswordChange
{
    public function __construct(
        public string $currentPassword,
        public string $newPassword,
        public string $confirmPassword,
    ) {
    }
}
