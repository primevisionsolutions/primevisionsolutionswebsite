<?php

declare(strict_types=1);

namespace App\SiteAudit\Http;

/**
 * Normalise et valide une adresse web soumise à l'audit sans autoriser d'identifiants ni de ports non standards.
 */
final class UrlNormalizer
{
    public const int MAX_LENGTH = 400;

    /**
     * @return array{url: string, host: string, scheme: string, port: int, explicitScheme: bool}
     */
    public function normalize(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || mb_strlen($trimmed, 'UTF-8') > self::MAX_LENGTH) {
            throw new AuditFetchException('url_invalide');
        }

        if (preg_match('/[\x00-\x20\x7F]/', $trimmed) === 1) {
            throw new AuditFetchException('url_invalide');
        }

        $explicitScheme = preg_match('#^https?://#i', $trimmed) === 1;
        if (!$explicitScheme && preg_match('#^[a-z][a-z0-9+.\-]*://#i', $trimmed) === 1) {
            throw new AuditFetchException('url_invalide');
        }

        $candidate = $explicitScheme ? $trimmed : 'https://' . ltrim($trimmed, '/');
        $parts = parse_url($candidate);
        if (!is_array($parts) || empty($parts['host']) || !is_string($parts['host'])) {
            throw new AuditFetchException('url_invalide');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new AuditFetchException('url_invalide');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new AuditFetchException('url_invalide');
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        if (!in_array($port, [80, 443], true)) {
            throw new AuditFetchException('url_invalide');
        }

        $host = $this->normalizeHost($parts['host']);
        $path = isset($parts['path']) && is_string($parts['path']) && $parts['path'] !== '' ? $parts['path'] : '/';
        $query = isset($parts['query']) && is_string($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
        $defaultPort = $scheme === 'https' ? 443 : 80;
        $portPart = $port !== $defaultPort ? ':' . $port : '';

        return [
            'url' => $scheme . '://' . $host . $portPart . $path . $query,
            'host' => $host,
            'scheme' => $scheme,
            'port' => $port,
            'explicitScheme' => $explicitScheme,
        ];
    }

    private function normalizeHost(string $rawHost): string
    {
        $host = rtrim(strtolower(trim($rawHost, "[] \t")), '.');
        if ($host === '' || strlen($host) > 253) {
            throw new AuditFetchException('url_invalide');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            throw new AuditFetchException('adresse_privee');
        }

        if (function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if (is_string($ascii) && $ascii !== '') {
                $host = strtolower($ascii);
            }
        }

        if (!str_contains($host, '.') || preg_match('/^[a-z0-9.\-]+$/', $host) !== 1) {
            throw new AuditFetchException('url_invalide');
        }

        return $host;
    }
}
