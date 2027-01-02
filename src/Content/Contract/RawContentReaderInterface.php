<?php

declare(strict_types=1);

namespace App\Content\Contract;

/**
 * Expose la lecture brute d'une valeur de contenu (notamment les champs image).
 */
interface RawContentReaderInterface
{
    public function rawValue(string $key, ?string $locale = null): mixed;
}
