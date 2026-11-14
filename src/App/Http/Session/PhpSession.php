<?php

namespace App\Http\Session;

use App\Infrastructure\Security\Security;

require_once \dirname(__DIR__, 3).'/Core/session.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Core/session.php (les fonctions historiques restent disponibles comme façades).
 */
final class PhpSession
{
  public static function isHttps(): bool {
    return class_exists('Security')
      ? Security::isHttps()
      : (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
  }

  public static function useProjectSavePath(): void {
    $d = STORAGE_PATH.'/sessions';
    if (!is_dir($d) || !is_writable($d)) return;
    session_save_path($d);
    if (random_int(1, 100) === 1) { // nettoyage des sessions de plus de 24 h
      foreach (glob($d.'/sess_*') ?: [] as $f) if (@filemtime($f) < time() - 86400) @unlink($f);
    }
  }

  public static function start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    self::useProjectSavePath();
    session_set_cookie_params([
      'lifetime' => 0,
      'path'     => (defined('PVS_BASE') && PVS_BASE !== '') ? PVS_BASE : '/',
      'secure'   => self::isHttps(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
    session_start();
  }
}
