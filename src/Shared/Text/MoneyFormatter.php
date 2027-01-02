<?php

declare(strict_types=1);

namespace App\Shared\Text;

/**
 * Formate un montant entier en euros selon la langue (français ou anglais britannique).
 */
final class MoneyFormatter
{
    private const string NBSP = "\u{00A0}";

    public static function euro(int $amount, string $locale = 'fr'): string
    {
        if (strtolower(trim($locale)) === 'en') {
            return '€' . number_format($amount, 0, '.', ',');
        }

        return number_format($amount, 0, ',', self::NBSP) . self::NBSP . '€';
    }
}
