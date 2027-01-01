<?php

declare(strict_types=1);

namespace App\Newsletter\Enum;

/**
 * États de la page /newsletter ; la valeur est aussi le code de la partie dans config/content/newsletter.php.
 */
enum LinkPageState: string
{
    case Invitation = 'invitation';
    case Confirm = 'confirmation';
    case Unsubscribe = 'desinscription';
    case Confirmed = 'confirmee';
    case Unsubscribed = 'desinscrite';
    case Expired = 'expiree';

    /**
     * Seuls ces deux états demandent un bouton qui enregistre quelque chose.
     */
    public function formPath(): ?string
    {
        return match ($this) {
            self::Confirm => '/newsletter/confirmation',
            self::Unsubscribe => '/newsletter/desinscription',
            default => null,
        };
    }
}
