<?php

declare(strict_types=1);

namespace App\Content\Contract;

/**
 * Vérifie que tous les repères [prix:…] et [contact:…] d'un texte correspondent à des valeurs connues.
 */
interface TokenValidatorInterface
{
    /**
     * Lève InvalidArgumentException si un repère est inconnu ou mal formé.
     */
    public function assertKnownTokens(string $text): void;
}
