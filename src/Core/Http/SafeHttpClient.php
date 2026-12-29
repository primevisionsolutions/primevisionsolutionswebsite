<?php

declare(strict_types=1);

namespace App\Core\Http;

use RuntimeException;

/**
 * Client HTTP cURL durci pour appeler des services externes connus sans redirection.
 */
final class SafeHttpClient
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
            curl_close($handle);
            throw new RuntimeException(sprintf('Échec cURL (code %d).', $errno));
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        return ['status' => $status, 'body' => $body];
    }
}
