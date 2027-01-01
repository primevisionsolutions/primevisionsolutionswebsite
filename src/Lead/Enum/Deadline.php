<?php

declare(strict_types=1);

namespace App\Lead\Enum;

/**
 * Délais proposés sur la page Contact, dans l'ordre d'affichage.
 */
enum Deadline: string
{
    case Flexible = 'flex';
    case Soon = 'asap';
    case Short = 'court';
    case Long = 'long';

    /**
     * Clé du libellé modifiable depuis le dashboard.
     */
    public function labelKey(): string
    {
        return 'contact.projet.delai_' . $this->value;
    }

    /**
     * Indique que le visiteur n'a rien précisé : le récapitulatif ne reprend pas ce choix.
     */
    public function isUnspecified(): bool
    {
        return $this === self::Flexible;
    }

    public static function fromInput(string $value): self
    {
        return self::tryFrom($value) ?? self::Flexible;
    }
}
