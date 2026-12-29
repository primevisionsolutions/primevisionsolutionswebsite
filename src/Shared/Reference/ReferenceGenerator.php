<?php

declare(strict_types=1);

namespace App\Shared\Reference;

use DateTimeImmutable;

/**
 * Génère une référence lisible au format PREFIX-AAAAMMJJ-XXXX.
 */
final class ReferenceGenerator
{
    public function generate(string $prefix, DateTimeImmutable $now): string
    {
        $cleanPrefix = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $prefix));
        $suffix = strtoupper(bin2hex(random_bytes(2)));

        return sprintf('%s-%s-%s', $cleanPrefix, $now->format('Ymd'), $suffix);
    }
}
