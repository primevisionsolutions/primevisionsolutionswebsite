<?php

declare(strict_types=1);

namespace App\Lead\Enum;

/**
 * Tranches de budget hors taxes proposées sur la page Contact, dans l'ordre d'affichage.
 */
enum BudgetRange: string
{
    case Unspecified = 'nsp';
    case Small = 's';
    case Medium = 'm';
    case Large = 'l';
    case ExtraLarge = 'xl';

    /**
     * Clé du libellé modifiable depuis le dashboard.
     */
    public function labelKey(): string
    {
        return 'contact.projet.budget_' . $this->value;
    }

    /**
     * Indique que le visiteur n'a rien précisé : le récapitulatif ne reprend pas ce choix.
     */
    public function isUnspecified(): bool
    {
        return $this === self::Unspecified;
    }

    public static function fromInput(string $value): self
    {
        return self::tryFrom($value) ?? self::Unspecified;
    }
}
