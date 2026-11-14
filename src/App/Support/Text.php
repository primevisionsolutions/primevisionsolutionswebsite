<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Nettoyage des saisies texte des formulaires publics.
 */
final class Text
{
    /** Une seule ligne : retours à la ligne et caractères de contrôle remplacés par des espaces. */
    public static function line(mixed $value): string
    {
        return trim((string) preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', is_scalar($value) ? (string) $value : ''));
    }

    /** Texte multiligne : caractères de contrôle retirés, longueur bornée (avec « … » si tronqué). */
    public static function multiline(mixed $value, int $maxLength): string
    {
        $text = str_replace("\r\n", "\n", is_scalar($value) ? (string) $value : '');
        $text = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $text));

        return mb_strlen($text, 'UTF-8') > $maxLength ? mb_substr($text, 0, $maxLength, 'UTF-8').'…' : $text;
    }

    /** Texte libre (message) : fins de ligne normalisées, caractères de contrôle supprimés, sans limite de longueur. */
    public static function body(mixed $value): string
    {
        $text = str_replace("\r\n", "\n", is_scalar($value) ? (string) $value : '');

        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text));
    }

    /** Une ligne bornée à $max caractères. */
    public static function short(mixed $value, int $max): string
    {
        return mb_substr(self::line($value), 0, $max, 'UTF-8');
    }

    public static function isEmail(string $email): bool
    {
        return mb_strlen($email, 'UTF-8') <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isPhone(string $phone): bool
    {
        return (bool) preg_match('/^[0-9 +().\-]{6,30}$/', $phone);
    }

    /** Valeur sûre pour un en-tête d'e-mail (aucun retour à la ligne : pas d'injection d'en-têtes). */
    public static function headerSafe(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\x00-\x1F\x7F]+/', '', $value));
    }

    /** Montant entier en euros au format français (espace fine insécable entre les milliers) : « 1 500 € ». */
    public static function euro(int $amount): string
    {
        return number_format($amount, 0, ',', "\u{202F}").' €';
    }
}
