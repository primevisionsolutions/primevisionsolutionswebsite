<?php
// Sessions durcies : dossier privé (storage/sessions), mode strict, cookies HttpOnly + SameSite.
function pvs_is_https(): bool {
  return class_exists('Security')
    ? Security::isHttps()
    : (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
}
function pvs_session_path(): void {
  $d = STORAGE_PATH.'/sessions';
  if (!is_dir($d) || !is_writable($d)) return;
  session_save_path($d);
  if (random_int(1, 100) === 1) { // nettoyage des sessions de plus de 24 h
    foreach (glob($d.'/sess_*') ?: [] as $f) if (@filemtime($f) < time() - 86400) @unlink($f);
  }
}
function pvs_session_start(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  ini_set('session.cookie_httponly', '1');
  pvs_session_path();
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => (defined('PVS_BASE') && PVS_BASE !== '') ? PVS_BASE : '/',
    'secure'   => pvs_is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}
