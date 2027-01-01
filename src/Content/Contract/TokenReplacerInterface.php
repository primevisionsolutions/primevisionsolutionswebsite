<?php

declare(strict_types=1);

namespace App\Content\Contract;

/**
 * Remplace les repères [prix:…] et [contact:…] dans un texte par leurs valeurs actuelles.
 */
interface TokenReplacerInterface
{
    public function replace(string $text): string;
}
