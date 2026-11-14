<?php

namespace App\Support;

require_once \dirname(__DIR__, 2).'/Support/helpers.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Support/helpers.php (les fonctions historiques restent disponibles comme façades).
 */
final class AppConfig
{
  public static function all(): array {
    static $c = null;
    if ($c !== null) return $c;
    $f = CONFIG_PATH.(function_exists('pvs_is_local') && pvs_is_local() ? '/app.local.php' : '/app.php');
    $c = is_file($f) ? require $f : [];
    return $c = is_array($c) ? $c : [];
  }

  public static function isReservedRoute(string $s): bool {
    static $r = null;
    $r ??= array_map(fn($p) => trim($p, '/'), array_keys(require CONFIG_PATH.'/routes.php'));
    return in_array($s, $r, true);
  }
}
