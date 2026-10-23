<?php
// Compatibilité sous-dossier en LOCAL uniquement (ex. Laragon : http://localhost/PrimeVisionSolutionsweb/public).
// En production : PVS_BASE = '' et aucune modification n'est appliquée.
if (!function_exists('pvs_is_local')) {
  function pvs_is_local(): bool {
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
