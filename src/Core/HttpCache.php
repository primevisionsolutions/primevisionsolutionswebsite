<?php
declare(strict_types=1);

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
            defined('PVS_AUTH_SESSION') ? (string)PVS_AUTH_SESSION : '', // constante définie seulement par l'administration (comportement v1)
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
