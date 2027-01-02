<?php

declare(strict_types=1);

namespace App\Shared\Text;

/**
 * Réduit du HTML ou des listes JSON à des lignes de texte simple.
 */
final class PlainText
{
    public static function fromHtml(string $html): string
    {
        $spaced = (string) preg_replace('#</(p|li|h[1-6]|tr|div)>|<br\s*/?>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\n\s*\n+/', "\n", $text));
    }

    /** Toutes les phrases d'une liste JSON, une par ligne. */
    public static function fromJson(string $json): string
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return '';
        }
        $lines = [];
        array_walk_recursive($decoded, static function (mixed $value) use (&$lines): void {
            if (is_string($value) && trim($value) !== '') {
                $lines[] = self::fromHtml($value);
            }
        });

        return implode("\n", $lines);
    }

    /**
     * @param list<string> $parts
     */
    public static function lines(array $parts): string
    {
        return implode("\n", array_filter(array_map('trim', $parts), static fn (string $part): bool => $part !== ''));
    }
}
