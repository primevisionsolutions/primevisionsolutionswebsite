<?php

declare(strict_types=1);

namespace App\Lead\Enum;

/**
 * Types de projet proposés sur la page Contact, dans l'ordre d'affichage.
 */
enum ProjectType: string
{
    case Unspecified = 'nsp';
    case NewProject = 'new';
    case Redesign = 'refonte';
    case Evolution = 'evol';

    /**
     * Clé du libellé modifiable depuis le dashboard.
     */
    public function labelKey(): string
    {
        return 'contact.projet.type_' . $this->value;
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
