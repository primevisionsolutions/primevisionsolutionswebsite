<?php

declare(strict_types=1);

namespace App\Estimate\Service;

/**
 * Convertit en entier positif un nombre saisi sous forme de texte dans le dashboard.
 */
final class EstimateNumber
{
    public static function parse(mixed $value, int $fallback): int
    {
        $trimmed = is_scalar($value) ? trim((string) $value) : '';

        return ($trimmed !== '' && preg_match('/^\d+$/', $trimmed) === 1) ? (int) $trimmed : $fallback;
    }
}
