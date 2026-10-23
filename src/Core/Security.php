<?php
declare(strict_types=1);

// Réglages PHP et en-têtes HTTP de sécurité, appliqués à chaque requête web.
final class Security
{
    public static function boot(): void
    {
        if (PHP_SAPI === 'cli') return;
        $local = function_exists('pvs_is_local') && pvs_is_local();
        ini_set('display_errors', $local ? '1' : '0');
        ini_set('log_errors', '1');
        $log = STORAGE_PATH.'/logs';
        if (is_dir($log) && is_writable($log)) ini_set('error_log', $log.'/php-error.log');

        if (headers_sent()) return;
        $cfg = is_file(CONFIG_PATH.'/security.php') ? (require CONFIG_PATH.'/security.php') : [];
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cross-Origin-Opener-Policy: same-origin');
        if (!empty($cfg['permissions'])) header('Permissions-Policy: '.$cfg['permissions']);
        if (!empty($cfg['csp']) && !$local) {
            $parts = [];
            foreach ($cfg['csp'] as $directive => $sources) $parts[] = $directive.' '.implode(' ', $sources);
            header('Content-Security-Policy: '.implode('; ', $parts));
        }
        if (!empty($cfg['hsts']) && !$local && !empty($_SERVER['HTTPS'])) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }
}
