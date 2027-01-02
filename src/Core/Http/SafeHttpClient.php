<?php

declare(strict_types=1);

namespace App\Core\Http;

use RuntimeException;

/**
 * Client HTTP cURL durci pour appeler des services externes connus sans redirection.
 */
final class SafeHttpClient implements JsonPosterInterface
{
    public function __construct(
        private readonly int $connectTimeoutSeconds = 3,
        private readonly int $timeoutSeconds = 5,
    ) {
    }

    /**
     * @param array<string, string> $formData
     * @param array<string, string> $headers
     * @return array{status: int, body: string}
     */
    public function postForm(string $url, array $formData, array $headers = []): array
    {
        $formattedHeaders = ['Content-Type: application/x-www-form-urlencoded'];
        foreach ($headers as $name => $value) {
            $formattedHeaders[] = sprintf('%s: %s', $name, $value);
        }

        return $this->execute($url, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($formData),
            CURLOPT_HTTPHEADER => $formattedHeaders,
        ]);
    }

    public function postJson(
        string $url,
        array $payload,
        array $headers = [],
        int $timeoutSeconds = 20,
        ?string $pinnedIp = null,
    ): array {
        $formattedHeaders = ['Content-Type: application/json', 'Accept: application/json'];
        foreach ($headers as $name => $value) {
            $formattedHeaders[] = sprintf('%s: %s', $name, $value);
        }

        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_TIMEOUT => $timeoutSeconds,
        ];
        if ($pinnedIp !== null) {
            $options += $this->pinningOptions($url, $pinnedIp);
        }

        $retryAfter = null;
        $options[CURLOPT_HEADERFUNCTION] = static function (\CurlHandle $handle, string $header) use (&$retryAfter): int {
            if (preg_match('/^retry-after:\s*(.+?)\s*$/i', $header, $match) === 1) {
                $date = ctype_digit($match[1]) ? false : strtotime($match[1]);
                $retryAfter = ctype_digit($match[1]) ? (int) $match[1] : ($date !== false ? max(0, $date - time()) : null);
            }

            return strlen($header);
        };

        return [...$this->execute($url, $options), 'retryAfter' => $retryAfter];
    }

    /**
     * Impose l'adresse contrôlée : la résolution DNS ne peut plus changer entre le contrôle et l'appel.
     *
     * @return array<int, mixed>
     */
    private function pinningOptions(string $url, string $ip): array
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $port = (int) (parse_url($url, PHP_URL_PORT) ?? 443);

        return [
            CURLOPT_RESOLVE => [sprintf('%s:%d:%s', $host, $port, str_contains($ip, ':') ? '[' . $ip . ']' : $ip)],
            CURLOPT_PROXY => '',
        ];
    }

    /**
     * @param array<int, mixed> $options
     * @return array{status: int, body: string}
     */
    private function execute(string $url, array $options): array
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($scheme !== 'https') {
            throw new RuntimeException('Seules les requêtes HTTPS sont autorisées.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Impossible d\'initialiser la requête cURL.');
        }

        $baseOptions = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeoutSeconds,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        curl_setopt_array($handle, $options + $baseOptions);
        $body = curl_exec($handle);
        if (!is_string($body)) {
            $errno = curl_errno($handle);
            throw new RuntimeException(sprintf('Échec cURL (code %d).', $errno), $errno);
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        return ['status' => $status, 'body' => $body];
    }
}
