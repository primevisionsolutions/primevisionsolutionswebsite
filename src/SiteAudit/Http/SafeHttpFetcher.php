<?php

declare(strict_types=1);

namespace App\SiteAudit\Http;

use App\Core\Log\Logger;
use App\Shared\Security\PublicAddressGuard;
use App\Shared\Security\UnsafeAddressException;
use App\SiteAudit\Dto\FetchResult;

/**
 * Exécute des requêtes HTTP(S) via cURL en épinglant l'IP publique vérifiée à chaque saut.
 */
final class SafeHttpFetcher
{
    private const string USER_AGENT = 'Mozilla/5.0 (compatible; PrimeVisionAudit/1.0; +https://primevisionsolutions.fr/audit-gratuit)';

    public function __construct(
        private readonly PublicAddressGuard $guard,
        private readonly UrlNormalizer $normalizer,
        private readonly Logger $logger,
    ) {
    }

    public function get(string $url, int $timeoutSec = 7, int $maxBytes = 1572864, int $maxRedirects = 4): FetchResult
    {
        if (!function_exists('curl_init')) {
            $this->logger->error('Audit HTTP indisponible : extension cURL absente.');
            throw new AuditFetchException('injoignable');
        }

        $deadline = microtime(true) + max(1, $timeoutSec);
        $currentUrl = $url;
        $redirects = 0;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $remaining = $this->remainingSeconds($deadline);
            $target = $this->normalizeHopTarget($currentUrl, $hop > 0);
            $publicIp = $this->resolveHost($target['host']);
            $result = $this->executeHop($target, $publicIp, $remaining, $maxBytes, $redirects);

            $location = $result->header('location');
            if ($this->isRedirect($result->statusCode)) {
                if ($location !== '' && $hop < $maxRedirects) {
                    $currentUrl = $this->resolveRedirect($target['url'], $target['scheme'], $location);
                    $redirects++;
                    continue;
                }
                throw new AuditFetchException('injoignable');
            }

            return $result;
        }

        throw new AuditFetchException('injoignable');
    }

    private function resolveHost(string $host): string
    {
        try {
            return $this->guard->resolvePublicIp($host);
        } catch (UnsafeAddressException $exception) {
            throw new AuditFetchException($exception->errorKey);
        }
    }

    private function remainingSeconds(float $deadline): int
    {
        $left = $deadline - microtime(true);
        if ($left <= 0.0) {
            throw new AuditFetchException('delai');
        }

        return max(1, (int) ceil($left));
    }

    /**
     * @return array{url: string, host: string, scheme: string, port: int, explicitScheme: bool}
     */
    private function normalizeHopTarget(string $url, bool $isRedirect): array
    {
        try {
            return $this->normalizer->normalize($url);
        } catch (AuditFetchException $exception) {
            if ($isRedirect && $exception->errorKey !== 'adresse_privee') {
                throw new AuditFetchException('injoignable');
            }
            throw $exception;
        }
    }

    /**
     * @param array{url: string, host: string, scheme: string, port: int, explicitScheme: bool} $target
     */
    private function executeHop(
        array $target,
        string $publicIp,
        int $timeoutSec,
        int $maxBytes,
        int $redirects,
    ): FetchResult {
        $headers = [];
        $body = '';
        $resolve = str_contains($publicIp, ':')
            ? sprintf('%s:%d:[%s]', $target['host'], $target['port'], $publicIp)
            : sprintf('%s:%d:%s', $target['host'], $target['port'], $publicIp);

        $ch = curl_init($target['url']);
        if ($ch === false) {
            throw new AuditFetchException('injoignable');
        }

        curl_setopt_array($ch, $this->curlOptions($resolve, $timeoutSec, $maxBytes, $headers, $body));
        if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        }

        curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $primaryIp = trim((string) curl_getinfo($ch, CURLINFO_PRIMARY_IP));
        $startTransfer = (float) curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME);
        $totalTime = (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME);

        if ($errno !== 0 && !($errno === CURLE_WRITE_ERROR && $status > 0 && $body !== '')) {
            $errorKey = $errno === CURLE_OPERATION_TIMEDOUT ? 'delai' : 'injoignable';
            $this->logger->warning('Échec de requête d’audit.', ['type' => $errorKey, 'curl_errno' => $errno]);
            throw new AuditFetchException($errorKey);
        }

        if ($primaryIp === '' || !$this->guard->isPublicIp($primaryIp)) {
            $this->logger->warning('Réponse d’audit refusée : adresse distante non publique.', ['type' => 'adresse_privee']);
            throw new AuditFetchException('adresse_privee');
        }

        return new FetchResult(
            finalUrl: $target['url'],
            statusCode: $status,
            headers: $headers,
            body: $body,
            size: strlen($body),
            responseTime: $startTransfer > 0.0 ? $startTransfer : $totalTime,
            redirects: $redirects,
        );
    }

    /**
     * @param array<string, string> $headers
     * @return array<int, mixed>
     */
    private function curlOptions(
        string $resolve,
        int $timeoutSec,
        int $maxBytes,
        array &$headers,
        string &$body,
    ): array {
        return [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_CONNECTTIMEOUT => min(4, $timeoutSec),
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => self::USER_AGENT,
            CURLOPT_HTTPHEADER => [
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language: fr-FR,fr;q=0.9,en;q=0.7',
            ],
            CURLOPT_RESOLVE => [$resolve],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function (mixed $ch, string $line) use (&$headers): int {
                $len = strlen($line);
                $trim = trim($line);
                if ($trim === '' || str_starts_with($trim, 'HTTP/')) {
                    return $len;
                }
                $pos = strpos($trim, ':');
                if ($pos !== false) {
                    $name = strtolower(trim(substr($trim, 0, $pos)));
                    $val = trim(substr($trim, $pos + 1));
                    if ($name === 'location' && isset($headers['location'])) {
                        return $len;
                    }
                    $headers[$name] = isset($headers[$name]) ? $headers[$name] . ', ' . $val : $val;
                }

                return $len;
            },
            CURLOPT_WRITEFUNCTION => static function (mixed $ch, string $chunk) use (&$body, $maxBytes): int {
                $remaining = $maxBytes - strlen($body);
                if ($remaining <= 0) {
                    return 0;
                }
                $body .= substr($chunk, 0, $remaining);

                return strlen($chunk);
            },
        ];
    }

    private function isRedirect(int $status): bool
    {
        return in_array($status, [301, 302, 303, 307, 308], true);
    }

    private function resolveRedirect(string $baseUrl, string $baseScheme, string $rawLocation): string
    {
        $location = trim($rawLocation);
        if (str_starts_with($location, '//')) {
            return $baseScheme . ':' . $location;
        }
        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        $origin = $baseScheme . '://' . $host . $port;
        $basePath = isset($parts['path']) && $parts['path'] !== '' ? $parts['path'] : '/';

        if (str_starts_with($location, '?')) {
            return $origin . $basePath . $location;
        }
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        $dir = rtrim(substr($basePath, 0, (int) strrpos($basePath, '/') + 1), '/');

        return $origin . $dir . '/' . ltrim($location, '/');
    }
}
