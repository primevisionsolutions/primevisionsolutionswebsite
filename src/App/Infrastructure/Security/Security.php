<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

// Réglages PHP, en-têtes HTTP de sécurité, limitation de débit par IP et utilitaires d'entrée sûrs.
final class Security
{
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        $xfp = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        return $xfp === 'https';
    }

    private static ?string $nonce = null;

    /**
     * Jeton aléatoire unique par requête, autorisant uniquement les scripts inline marqués nonce="…"
     * (remplace 'unsafe-inline' dans la CSP).
     */
    public static function nonce(): string
    {
        if (self::$nonce === null) {
            self::$nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
            self::emitCspHeader();
        }
        return self::$nonce;
    }

    /** Attribut HTML prêt à l'emploi : <script<?= Security::nonceAttr() ?>> */
    public static function nonceAttr(): string
    {
        return ' nonce="'.self::nonce().'"';
    }

    private static function emitCspHeader(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        $local = function_exists('pvs_is_local') && pvs_is_local();
        if ($local) {
            return;
        }
        $cfg = is_file(CONFIG_PATH.'/security.php') ? (require CONFIG_PATH.'/security.php') : [];
        if (empty($cfg['csp']) || !is_array($cfg['csp'])) {
            return;
        }
        $parts = [];
        foreach ($cfg['csp'] as $directive => $sources) {
            if ($directive === 'script-src' && self::$nonce !== null) {
                $sources[] = "'nonce-".self::$nonce."'";
            }
            $parts[] = trim($directive.' '.implode(' ', $sources));
        }
        header('Content-Security-Policy: '.implode('; ', $parts));
    }

    public static function boot(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $local = function_exists('pvs_is_local') && pvs_is_local();
        ini_set('display_errors', $local ? '1' : '0');
        ini_set('log_errors', '1');
        $log = STORAGE_PATH.'/logs';
        if (is_dir($log) && is_writable($log)) {
            ini_set('error_log', $log.'/php-error.log');
        }

        if (headers_sent()) {
            return;
        }
        $cfg = is_file(CONFIG_PATH.'/security.php') ? (require CONFIG_PATH.'/security.php') : [];
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('X-Permitted-Cross-Domain-Policies: none');
        if (!empty($cfg['permissions'])) {
            header('Permissions-Policy: '.$cfg['permissions']);
        }
        self::emitCspHeader();
        if (!empty($cfg['hsts']) && !$local && self::isHttps()) {
            header('Strict-Transport-Security: '.($cfg['hsts_value'] ?? 'max-age=31536000; includeSubDomains'));
        }
    }

    /**
     * Lecture bornée d'un corps JSON pour prévenir toute saturation mémoire ou pile (DoS).
     *
     * @return array<string,mixed>|null
     */
    public static function readJsonBody(int $maxBytes = 65536, int $maxDepth = 20): ?array
    {
        $contentLen = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
        if ($contentLen > $maxBytes) {
            return null;
        }
        $raw = file_get_contents('php://input', false, null, 0, max(0, $maxBytes) + 1);
        if (!is_string($raw) || $raw === '' || strlen($raw) > $maxBytes) {
            return null;
        }
        $decoded = json_decode($raw, true, max(1, $maxDepth));
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Limitation de débit par IP hachée (SHA-256) stockée dans storage/cache/,
     * insensible à la suppression ou au renouvellement des cookies de session.
     */
    public static function rateLimit(string $scope, int $maxHits, int $windowSec, ?string $ip = null): bool
    {
        $ip = trim($ip ?? (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($ip === '') {
            return true;
        }

        $dir = STORAGE_PATH.'/cache';
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            return true;
        }

        $safeScope = preg_replace('/[^a-z0-9_-]/i', '', $scope) ?: 'default';
        $key  = hash('sha256', 'pvs-rl|'.$safeScope.'|'.$ip);
        $file = $dir.'/rl_'.substr($key, 0, 28).'.json';
        $now  = time();

        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            return true;
        }

        $allowed = true;
        if (@flock($fp, LOCK_EX)) {
            $raw  = stream_get_contents($fp);
            $hits = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            if (!is_array($hits)) {
                $hits = [];
            }
            $hits = array_values(array_filter($hits, static fn($t) => is_int($t) && ($now - $t) < $windowSec));
            if (count($hits) >= $maxHits) {
                $allowed = false;
            } else {
                $hits[] = $now;
            }
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string) json_encode($hits));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        fclose($fp);

        // Nettoyage probabiliste léger des anciens fichiers de limitation expirés (> 2 h)
        if (random_int(1, 200) === 1) {
            foreach (glob($dir.'/rl_*.json') ?: [] as $old) {
                if (@filemtime($old) < $now - 7200) {
                    @unlink($old);
                }
            }
        }

        return $allowed;
    }

    /**
     * Assainit une adresse ou valeur destinée à un en-tête SMTP (bloque toute injection CRLF).
     */
    public static function cleanEmailHeader(string $val): string
    {
        return trim((string) preg_replace('/[\r\n\x00-\x1F\x7F]+/', '', $val));
    }

    /**
     * Vérifie rigoureusement un fichier image téléversé (is_uploaded_file + MIME réel finfo + getimagesize + dimensions max).
     *
     * @return string|null Extension sûre ('jpg', 'png' ou 'webp') ou null si refusé.
     */
    public static function validateUploadedImage(string $tmpPath, int $sizeBytes, int $maxBytes): ?string
    {
        if ($tmpPath === '' || $sizeBytes <= 0 || $sizeBytes > $maxBytes) {
            return null;
        }
        if (PHP_SAPI !== 'cli' && !is_uploaded_file($tmpPath)) {
            return null;
        }
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi !== false) {
                $mime = (string) @finfo_file($fi, $tmpPath);
                @finfo_close($fi);
                if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    return null;
                }
            }
        }
        $info = @getimagesize($tmpPath);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }
        // Protection contre les bombes de décompression d'images (pixel flood)
        if ((int) $info[0] > 8000 || (int) $info[1] > 8000 || ((int) $info[0] * (int) $info[1]) > 36000000) {
            return null;
        }
        return [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
        ][$info[2]] ?? null;
    }
}
