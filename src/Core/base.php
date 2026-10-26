<?php
// Compatibilité sous-dossier en LOCAL uniquement (ex. Laragon : http://localhost/PrimeVisionSolutionsweb/public).
// En production : PVS_BASE = '' et aucune modification n'est appliquée.
// Sécurité : vérifie impérativement REMOTE_ADDR loopback (et l'absence d'IP externe relayée)
// afin d'empêcher tout contournement en production par usurpation de l'en-tête HTTP Host.
if (!function_exists('pvs_is_local')) {
  function pvs_is_local(): bool {
    if (PHP_SAPI === 'cli') {
      return defined('CONFIG_PATH')
        && is_file(CONFIG_PATH.'/app.local.php')
        && !is_file(CONFIG_PATH.'/app.php');
    }
    $loopbacks = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];
    $remote = strtolower(trim((string)($_SERVER['REMOTE_ADDR'] ?? '')));
    if (!in_array($remote, $loopbacks, true)) {
      return false;
    }
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP'] as $hdr) {
      if (!empty($_SERVER[$hdr])) {
        foreach (explode(',', (string)$_SERVER[$hdr]) as $part) {
          $ip = strtolower(trim($part));
          if ($ip !== '' && !in_array($ip, $loopbacks, true)) {
            return false;
          }
        }
      }
    }
    $h = (string)($_SERVER['HTTP_HOST'] ?? '');
    return (bool)preg_match('/^(localhost|127\.0\.0\.1|\[::1\]|[a-z0-9.-]+\.(test|local|localhost))(:\d+)?$/i', $h);
  }
}
if (!defined('PVS_BASE')) {
  $pvsBase = '';
  if (pvs_is_local()) {
    $doc  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $root = realpath(PUBLIC_PATH);
    if ($doc && $root) {
      $doc  = rtrim(str_replace('\\', '/', $doc), '/');
      $root = rtrim(str_replace('\\', '/', $root), '/');
      if (strlen($root) > strlen($doc) && strncasecmp($root, $doc, strlen($doc)) === 0) $pvsBase = substr($root, strlen($doc));
    }
  }
  define('PVS_BASE', $pvsBase);
  if ($pvsBase !== '' && PHP_SAPI !== 'cli') {
    ob_start(function (string $html): string {
      foreach (headers_list() as $h) {
        if (stripos($h, 'content-type:') === 0 && stripos($h, 'html') === false) return $html;
      }
      return preg_replace('~\b(href|src|srcset|action|data-endpoint|poster)="/(?!/)~i', '$1="'.PVS_BASE.'/', $html);
    });
  }
}
