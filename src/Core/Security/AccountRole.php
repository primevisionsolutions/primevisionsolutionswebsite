<?php

declare(strict_types=1);

namespace App\Core\Security;

/**
 * Rôles autorisés sur le tableau de bord d'administration.
 */
enum AccountRole: string
{
    case Editor = 'editor';
    case Admin = 'admin';

    public function includes(self $other): bool
    {
        return match ($this) {
            self::Admin => true,
            self::Editor => $other === self::Editor,
        };
    }
}
