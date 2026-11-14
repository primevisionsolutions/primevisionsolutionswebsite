<?php
declare(strict_types=1);

use App\Admin\AdminSession;
use App\Http\Cache\NativeHeaderState;
use App\Http\Cache\PageCache;

/**
 * Façade de compatibilité : le cache de pages est implémenté par App\Http\Cache\PageCache (version 2).
 * Elle reste utilisée par le code historique pour purger le cache et indiquer une date de modification.
 */
final class HttpCache
{
    public const TTL = PageCache::TTL;

    private static ?PageCache $instance = null;

    public static function instance(): PageCache
    {
        return self::$instance ??= new PageCache(
            STORAGE_PATH.'/cache',
            new NativeHeaderState(),
            static function (): bool {
                if (!function_exists('pvs_trust_settings')) return true;
                $trust = pvs_trust_settings();
                return !array_key_exists('enable_public_cache', $trust) || !empty($trust['enable_public_cache']);
            },
            is_file(CONFIG_PATH.'/sitemap-dates.php') ? (array)(require CONFIG_PATH.'/sitemap-dates.php') : [],
            // Cookie de l'administration : toujours pris en compte (en v1, son nom n'était connu qu'après le chargement
            // de l'administration, si bien qu'une page vue par un administrateur connecté pouvait être mise en cache
            // public avec sa barre d'outils).
            AdminSession::COOKIE,
            defined('PVS_LANG_COOKIE') ? (string)PVS_LANG_COOKIE : 'pv_lang',
        );
    }

    public static function purge(): void
    {
        self::instance()->purge();
    }

    public static function hintLastModified(?string ...$candidates): void
    {
        self::instance()->hintLastModified(...$candidates);
    }

    public static function reset(): void
    {
        self::instance()->resetHint();
    }
}
