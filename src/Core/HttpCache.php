<?php
declare(strict_types=1);

/**
 * Cache HTTP + cache serveur 300 s des pages publiques en lecture seule (A3) :
 * - N'émet `Cache-Control: public, max-age=300` + `ETag` + `Last-Modified` + réponse `304 Not Modified`
 *   QUE si aucune session PHP n'est active, aucun cookie d'administration ni de langue secondaire
 *   n'est présent, aucun aperçu privé n'est demandé et l'interrupteur `/admin/` est actif.
 * - Stocke une copie serveur de 300 s dans `storage/cache/` (purgée instantanément à chaque sauvegarde `/admin/`)
 *   pour accélérer fortement le TTFB (200 et 304) en production mutualisée.
 * - Garantit `Cache-Control: no-store` sur toutes les réponses personnalisées ou liées à une session.
 */
final class HttpCache
{
    public const TTL = 300;

    /** Pages qui démarrent une session ou traitent une action dynamique (jamais mises en cache public). */
    private const DYNAMIC_ROUTES = [
        'contact', 'carriere', 'newsletter',
        'simulateur', 'simulateur-lead', 'simulateur-pdf',
        'audit-gratuit', 'audit-run', 'audit-pdf', 'audit-lead',
        'demo-ia', 'configurateur-style', 'simulateur-mobile', 'atelier-lead',
        'chatbot-lead', 'chatbot-ask', '404',
    ];

    private static ?int $lastModifiedTs = null;

    public static function reset(): void
    {
        self::$lastModifiedTs = null;
    }

    public static function purge(): void
    {
        if (!defined('STORAGE_PATH')) return;
        $dir = STORAGE_PATH.'/cache';
        if (!is_dir($dir)) return;
        foreach (glob($dir.'/http_*.json') ?: [] as $f) {
            @unlink($f);
        }
        $m = self::purgeMarker();
        if ($m !== '' && is_writable($dir)) @touch($m);
    }

    public static function hintLastModified(?string ...$candidates): void
    {
        $now = time();
        foreach ($candidates as $c) {
            if ($c === null) continue;
            $c = trim($c);
            if ($c === '') continue;
            $ts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $c)
                ? strtotime($c.' 08:00:00 UTC')
                : strtotime($c);
            if ($ts !== false && $ts > 0) {
                if ($ts > $now) $ts = $now;
                if (self::$lastModifiedTs === null || $ts > self::$lastModifiedTs) {
                    self::$lastModifiedTs = $ts;
                }
            }
        }
    }

    public static function resolveDefaultLastModified(string $uriPath): int
    {
        if (self::$lastModifiedTs !== null) {
            return self::$lastModifiedTs;
        }
        $now = time();
        // Plancher = dernière purge du cache (chaque sauvegarde /admin/ purge) : un texte modifié dans le
        // dashboard ne peut jamais être servi avec un Last-Modified antérieur à sa modification
        // (sinon un client qui revalide uniquement par If-Modified-Since recevrait un 304 périmé).
        $floor = self::lastPurgeTs();
        $datesFile = defined('CONFIG_PATH') ? CONFIG_PATH.'/sitemap-dates.php' : '';
        if ($datesFile !== '' && is_file($datesFile)) {
            $dates = require $datesFile;
            if (is_array($dates) && isset($dates[$uriPath]) && is_string($dates[$uriPath])) {
                $ts = strtotime($dates[$uriPath].' 08:00:00 UTC');
                if ($ts !== false && $ts > 0) {
                    return min(max($ts, $floor), $now);
                }
            }
        }
        // Aucune date éditoriale connue : date de génération de cette entrée de cache (pas de date codée en dur).
        return $now;
    }

    private static function purgeMarker(): string
    {
        return defined('STORAGE_PATH') ? STORAGE_PATH.'/cache/.last_purge' : '';
    }

    private static function lastPurgeTs(): int
    {
        $m = self::purgeMarker();
        if ($m === '' || !is_file($m)) return 0;
        clearstatcache(true, $m);
        return (int)@filemtime($m);
    }

    public static function isRequestEligible(string $method, string $routePage = ''): bool
    {
        if (!in_array($method, ['GET', 'HEAD'], true)) return false;
        if ($routePage !== '' && in_array($routePage, self::DYNAMIC_ROUTES, true)) return false;
        if (session_status() === PHP_SESSION_ACTIVE) return false;
        if (!empty($_GET['preview']) || isset($_GET['preview']) || isset($_GET['candidature']) || isset($_GET['lang'])) return false;
        if ((string)($_SERVER['QUERY_STRING'] ?? '') !== '') return false;

        if (defined('PVS_AUTH_SESSION') && !empty($_COOKIE[PVS_AUTH_SESSION])) return false;

        if (defined('PVS_LANG_COOKIE') && !empty($_COOKIE[PVS_LANG_COOKIE])) {
            $ckLang = strtolower(trim((string)$_COOKIE[PVS_LANG_COOKIE]));
            if ($ckLang !== '' && $ckLang !== 'fr') return false;
        }

        if (function_exists('pvs_trust_settings')) {
            $trust = pvs_trust_settings();
            if (array_key_exists('enable_public_cache', $trust) && empty($trust['enable_public_cache'])) {
                return false;
            }
        }

        return true;
    }

    public static function isPublicCacheable(string $method): bool
    {
        if (!self::isRequestEligible($method)) return false;
        if (http_response_code() !== 200) return false;

        foreach (headers_list() as $h) {
            $low = strtolower($h);
            if (str_starts_with($low, 'set-cookie:')) return false;
            if (str_starts_with($low, 'cache-control:') && (str_contains($low, 'no-store') || str_contains($low, 'private'))) {
                return false;
            }
            if (str_starts_with($low, 'location:')) return false;
        }

        return true;
    }

    private static function cacheFile(string $uriPath): string
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'primevisionsolutions.fr'));
        return STORAGE_PATH.'/cache/http_'. substr(hash('sha256', $host.'|'.$uriPath), 0, 24).'.json';
    }

    public static function tryServe(string $method, string $uriPath, string $routePage): bool
    {
        if (!defined('STORAGE_PATH') || headers_sent()) return false;
        if (!self::isRequestEligible($method, $routePage)) return false;

        $file = self::cacheFile($uriPath);
        if (!is_file($file)) return false;
        $mtime = @filemtime($file);
        if (!$mtime || (time() - $mtime) >= self::TTL) return false;

        $raw = @file_get_contents($file);
        if ($raw === false) return false;
        $entry = json_decode($raw, true);
        if (!is_array($entry) || !isset($entry['etag'], $entry['last_mod_ts'], $entry['body'])) return false;

        if (!empty($entry['content_type']) && is_string($entry['content_type'])) {
            header('Content-Type: '.$entry['content_type']);
        }
        if (!empty($entry['robots_hdr']) && is_string($entry['robots_hdr'])) {
            header('X-Robots-Tag: '.$entry['robots_hdr']);
        }

        self::emitCacheAndSend(
            (string)$entry['body'],
            (string)$entry['etag'],
            (int)$entry['last_mod_ts'],
            $method
        );
        return true;
    }

    public static function finalize(string $body, string $method, string $uriPath, string $routePage = ''): void
    {
        if (headers_sent()) {
            if ($method !== 'HEAD') echo $body;
            return;
        }

        if (!self::isPublicCacheable($method) || ($routePage !== '' && in_array($routePage, self::DYNAMIC_ROUTES, true))) {
            $hasExplicitCache = false;
            foreach (headers_list() as $h) {
                if (stripos($h, 'Cache-Control:') === 0) {
                    $hasExplicitCache = true;
                    break;
                }
            }
            if (!$hasExplicitCache && http_response_code() === 200) {
                header('Cache-Control: no-store');
            }
            if ($method !== 'HEAD') echo $body;
            return;
        }

        $etag      = '"'.substr(hash('sha256', $body), 0, 32).'"';
        $lastModTs = self::resolveDefaultLastModified($uriPath);

        if (defined('STORAGE_PATH') && is_dir(STORAGE_PATH.'/cache') && is_writable(STORAGE_PATH.'/cache')) {
            $ct = 'text/html; charset=UTF-8';
            $rb = '';
            foreach (headers_list() as $h) {
                if (stripos($h, 'Content-Type:') === 0) $ct = trim(substr($h, 13));
                if (stripos($h, 'X-Robots-Tag:') === 0) $rb = trim(substr($h, 13));
            }
            $payload = json_encode([
                'etag'         => $etag,
                'last_mod_ts'  => $lastModTs,
                'content_type' => $ct,
                'robots_hdr'   => $rb,
                'body'         => $body,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($payload)) {
                $cf  = self::cacheFile($uriPath);
                $tmp = $cf.'.'.bin2hex(random_bytes(3)).'.tmp';
                if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
                    @rename($tmp, $cf);
                }
            }
        }

        self::emitCacheAndSend($body, $etag, $lastModTs, $method);
    }

    private static function emitCacheAndSend(string $body, string $etag, int $lastModTs, string $method): void
    {
        header_remove('Pragma');
        header_remove('Expires');

        $lastMod = gmdate('D, d M Y H:i:s', $lastModTs).' GMT';
        header('Cache-Control: public, max-age='.self::TTL);
        header('ETag: '.$etag);
        header('Last-Modified: '.$lastMod);
        header('Vary: Accept-Encoding');

        $notModified = false;
        $inm = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        $ims = trim((string)($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? ''));

        if ($inm !== '') {
            if ($inm === '*') {
                $notModified = true;
            } else {
                foreach (explode(',', $inm) as $cand) {
                    $cand = trim($cand);
                    if (str_starts_with($cand, 'W/')) {
                        $cand = trim(substr($cand, 2));
                    }
                    if ($cand === $etag) {
                        $notModified = true;
                        break;
                    }
                }
            }
        } elseif ($ims !== '') {
            $imsTs = strtotime($ims);
            if ($imsTs !== false && $lastModTs <= $imsTs) {
                $notModified = true;
            }
        }

        if ($notModified) {
            http_response_code(304);
            return;
        }

        if ($method !== 'HEAD') {
            echo $body;
        }
    }
}
