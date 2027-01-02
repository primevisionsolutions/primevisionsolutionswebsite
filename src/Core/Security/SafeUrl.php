<?php

declare(strict_types=1);

namespace App\Core\Security;

/**
 * Valide et filtre les adresses URL et liens internes contre les schémas et caractères dangereux.
 */
final class SafeUrl
{
    public static function sanitize(?string $raw, bool $allowAnchor = false): ?string
    {
        if ($raw === null) {
            return null;
        }

        $url = trim($raw);
        if ($url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return null;
        }

        if ($allowAnchor && str_starts_with($url, '#')) {
            return strlen($url) > 1 ? $url : null;
        }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $url, $matches) !== 1) {
            return null;
        }

        $scheme = strtolower($matches[1]);
        if ($scheme === 'mailto' || $scheme === 'tel') {
            return $url;
        }

        if ($scheme === 'https' && str_starts_with(strtolower($url), 'https://')) {
            $host = parse_url($url, PHP_URL_HOST);

            return is_string($host) && $host !== '' ? $url : null;
        }

        return null;
    }

    public static function isHttps(string $raw): bool
    {
        $url = trim($raw);
        if ($url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        return strtolower((string) ($parts['scheme'] ?? '')) === 'https';
    }
}
