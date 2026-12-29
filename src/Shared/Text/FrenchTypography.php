<?php

declare(strict_types=1);

namespace App\Shared\Text;

/**
 * Applique les espaces insécables françaises avant ? ! : ; » € et après «.
 */
final class FrenchTypography
{
    private const string NBSP = "\u{00A0}";

    public function apply(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $text = (string) preg_replace('/\s+([?!:;»€])/u', self::NBSP . '$1', $text);
        $text = (string) preg_replace('/(«)\s+/u', '$1' . self::NBSP, $text);

        return $text;
    }
}
