<?php

declare(strict_types=1);

namespace App\Http\Cache;

use App\Http\Request;
use App\Http\Response;
use Closure;

/**
 * Cache HTTP des pages publiques en lecture seule.
 *
 * - Une page n'est mise en cache (300 s, copie serveur dans storage/cache + Cache-Control public, ETag,
 *   Last-Modified, réponse 304) que si aucune session n'est ouverte, qu'aucun cookie d'administration ou de
 *   langue secondaire n'est présent, que l'URL n'a pas de paramètre et que l'interrupteur /admin est actif.
 * - Toute réponse personnalisée ou liée à une session reçoit « Cache-Control: no-store ».
 * - La copie serveur est purgée à chaque enregistrement dans l'administration.
 */
final class PageCache
{
    public const TTL = 300;

    /** Pages qui démarrent une session ou traitent une action (jamais mises en cache public). */
    private const DYNAMIC_PAGES = [
        'contact', 'carriere', 'newsletter',
        'simulateur', 'simulateur-lead', 'simulateur-pdf',
        'audit-gratuit', 'audit-run', 'audit-pdf', 'audit-lead',
        'demo-ia', 'configurateur-style', 'simulateur-mobile', 'atelier-lead',
        'chatbot-lead', 'chatbot-ask', '404',
    ];

    private ?int $lastModifiedHint = null;

    /**
     * @param Closure(): bool                      $publicCacheEnabled interrupteur « enable_public_cache » de /admin
     * @param array<string, string>                $editorialDates     chemin => date éditoriale connue (YYYY-MM-DD)
     */
    public function __construct(
        private readonly string $cacheDir,
        private readonly HeaderState $state,
        private readonly Closure $publicCacheEnabled,
        private readonly array $editorialDates,
        private readonly string $authCookie,
        private readonly string $langCookie,
    ) {}

    /** Date de dernière modification réelle fournie par la page (article, réalisation…) ; la plus récente l'emporte. */
    public function hintLastModified(?string ...$candidates): void
    {
        $now = time();
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                continue;
            }
            $ts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $candidate)
                ? strtotime($candidate.' 08:00:00 UTC')
                : strtotime($candidate);
            if ($ts !== false && $ts > 0) {
                $ts = min($ts, $now);
                if ($this->lastModifiedHint === null || $ts > $this->lastModifiedHint) {
                    $this->lastModifiedHint = $ts;
                }
            }
        }
    }

    public function resetHint(): void
    {
        $this->lastModifiedHint = null;
    }

    public function purge(): void
    {
        if (!is_dir($this->cacheDir)) {
            return;
        }
        foreach (glob($this->cacheDir.'/http_*.json') ?: [] as $file) {
            @unlink($file);
        }
        if (is_writable($this->cacheDir)) {
            @touch($this->purgeMarker());
        }
    }

    /** Réponse servie depuis la copie serveur encore valide, ou null. */
    public function lookup(Request $request, string $page): ?Response
    {
        if ($this->state->headersSent() || !$this->isRequestEligible($request, $page)) {
            return null;
        }
        $file = $this->cacheFile($request);
        $mtime = is_file($file) ? (int) @filemtime($file) : 0;
        if ($mtime === 0 || (time() - $mtime) >= self::TTL) {
            return null;
        }
        $entry = json_decode((string) @file_get_contents($file), true);
        if (!is_array($entry) || !isset($entry['etag'], $entry['last_mod_ts'], $entry['body'])) {
            return null;
        }

        $headers = [];
        if (is_string($entry['content_type'] ?? null) && $entry['content_type'] !== '') {
            $headers['Content-Type'] = $entry['content_type'];
        }
        if (is_string($entry['robots_hdr'] ?? null) && $entry['robots_hdr'] !== '') {
            $headers['X-Robots-Tag'] = $entry['robots_hdr'];
        }

        return $this->cacheableResponse($request, (string) $entry['body'], (string) $entry['etag'], (int) $entry['last_mod_ts'], $headers);
    }

    /**
     * Réponse finale d'une page rendue : mise en cache si elle est publique, sinon « no-store ».
     *
     * @param array<string, string> $headers en-têtes propres à la réponse (ex. Content-Type d'un flux XML) ;
     *                                       ils s'ajoutent à ceux déjà émis par les vues avec header()
     */
    public function store(Request $request, string $page, string $body, array $headers = []): Response
    {
        $status = $this->state->status();
        if ($this->state->headersSent()) {
            return Response::passthrough($body, $status);
        }

        if (!$this->isPublicCacheable($request, $page, $headers)) {
            $response = Response::passthrough($body, $status);
            foreach ($headers as $name => $value) {
                $response->setHeader($name, $value);
            }
            if ($status === 200 && !$this->hasHeader('cache-control') && !self::has($headers, 'Cache-Control')) {
                $response->setHeader('Cache-Control', 'no-store');
            }

            return $response;
        }

        $etag = '"'.substr(hash('sha256', $body), 0, 32).'"';
        $lastModified = $this->resolveLastModified($request->path());
        $contentType = 'text/html; charset=UTF-8';
        $robots = '';
        foreach ($this->state->headers() as $header) {
            if (stripos($header, 'Content-Type:') === 0) {
                $contentType = trim(substr($header, 13));
            }
            if (stripos($header, 'X-Robots-Tag:') === 0) {
                $robots = trim(substr($header, 13));
            }
        }
        foreach ($headers as $name => $value) {
            if (strcasecmp($name, 'Content-Type') === 0) {
                $contentType = $value;
            }
            if (strcasecmp($name, 'X-Robots-Tag') === 0) {
                $robots = $value;
            }
        }
        $this->write($request, [
            'etag' => $etag,
            'last_mod_ts' => $lastModified,
            'content_type' => $contentType,
            'robots_hdr' => $robots,
            'body' => $body,
        ]);

        return $this->cacheableResponse($request, $body, $etag, $lastModified, $headers);
    }

    /** @param array<string, string> $headers */
    private static function has(array $headers, string $name): bool
    {
        foreach (array_keys($headers) as $key) {
            if (strcasecmp($key, $name) === 0) {
                return true;
            }
        }

        return false;
    }

    private function isRequestEligible(Request $request, string $page = ''): bool
    {
        if (!in_array($request->method, ['GET', 'HEAD'], true)) {
            return false;
        }
        if ($page !== '' && in_array($page, self::DYNAMIC_PAGES, true)) {
            return false;
        }
        if ($this->state->sessionActive()) {
            return false;
        }
        foreach (['preview', 'candidature', 'lang'] as $param) {
            if (array_key_exists($param, $request->query)) {
                return false;
            }
        }
        if ($request->queryString() !== '') {
            return false;
        }
        if ($this->authCookie !== '' && !empty($request->cookies[$this->authCookie])) {
            return false;
        }
        $lang = strtolower(trim((string) ($request->cookies[$this->langCookie] ?? '')));
        if ($lang !== '' && $lang !== 'fr') {
            return false;
        }

        return ($this->publicCacheEnabled)();
    }

    /** @param array<string, string> $headers en-têtes propres à la réponse */
    private function isPublicCacheable(Request $request, string $page, array $headers = []): bool
    {
        if (!$this->isRequestEligible($request, $page) || $this->state->status() !== 200) {
            return false;
        }
        $responseHeaders = array_map(static fn(string $name, string $value): string => $name.': '.$value, array_keys($headers), $headers);
        foreach ([...$this->state->headers(), ...$responseHeaders] as $header) {
            $low = strtolower($header);
            if (str_starts_with($low, 'set-cookie:') || str_starts_with($low, 'location:')) {
                return false;
            }
            if (str_starts_with($low, 'cache-control:') && (str_contains($low, 'no-store') || str_contains($low, 'private'))) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, string> $headers
     */
    private function cacheableResponse(Request $request, string $body, string $etag, int $lastModified, array $headers): Response
    {
        $headers += [
            'Cache-Control' => 'public, max-age='.self::TTL,
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $lastModified).' GMT',
            'Vary' => 'Accept-Encoding',
        ];
        $notModified = $this->isNotModified($request, $etag, $lastModified);
        $response = new Response($notModified ? '' : $body, $notModified ? 304 : 200, $headers);

        return $response->withoutHeader('Pragma')->withoutHeader('Expires');
    }

    /** L'ETag (If-None-Match) prime sur la date (If-Modified-Since). */
    private function isNotModified(Request $request, string $etag, int $lastModified): bool
    {
        $ifNoneMatch = trim($request->header('If-None-Match'));
        if ($ifNoneMatch !== '') {
            if ($ifNoneMatch === '*') {
                return true;
            }
            foreach (explode(',', $ifNoneMatch) as $candidate) {
                $candidate = trim($candidate);
                if (str_starts_with($candidate, 'W/')) {
                    $candidate = trim(substr($candidate, 2));
                }
                if ($candidate === $etag) {
                    return true;
                }
            }

            return false;
        }
        $ifModifiedSince = trim($request->header('If-Modified-Since'));
        if ($ifModifiedSince !== '') {
            $since = strtotime($ifModifiedSince);

            return $since !== false && $lastModified <= $since;
        }

        return false;
    }

    private function resolveLastModified(string $path): int
    {
        if ($this->lastModifiedHint !== null) {
            return $this->lastModifiedHint;
        }
        $now = time();
        // Plancher = dernière purge : un texte modifié dans le dashboard n'est jamais servi avec une date antérieure.
        $floor = $this->lastPurge();
        $date = $this->editorialDates[$path] ?? null;
        if (is_string($date)) {
            $ts = strtotime($date.' 08:00:00 UTC');
            if ($ts !== false && $ts > 0) {
                return min(max($ts, $floor), $now);
            }
        }

        return $now;
    }

    private function hasHeader(string $lowerName): bool
    {
        foreach ($this->state->headers() as $header) {
            if (stripos($header, $lowerName.':') === 0) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $entry */
    private function write(Request $request, array $entry): void
    {
        if (!is_dir($this->cacheDir) || !is_writable($this->cacheDir)) {
            return;
        }
        $payload = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($payload)) {
            return;
        }
        $file = $this->cacheFile($request);
        $tmp = $file.'.'.bin2hex(random_bytes(3)).'.tmp';
        if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
            @rename($tmp, $file);
        }
    }

    private function cacheFile(Request $request): string
    {
        $host = strtolower((string) ($request->server['HTTP_HOST'] ?? 'primevisionsolutions.fr'));

        return $this->cacheDir.'/http_'.substr(hash('sha256', $host.'|'.$request->path()), 0, 24).'.json';
    }

    private function purgeMarker(): string
    {
        return $this->cacheDir.'/.last_purge';
    }

    private function lastPurge(): int
    {
        $marker = $this->purgeMarker();
        if (!is_file($marker)) {
            return 0;
        }
        clearstatcache(true, $marker);

        return (int) @filemtime($marker);
    }
}
