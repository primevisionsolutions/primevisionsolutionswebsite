<?php
// Vide les caches applicatifs (storage/cache/) et réinitialise OPcache CLI si disponible.
// Usage : php scripts/clear-cache.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

require dirname(__DIR__).'/src/bootstrap.php';

$cacheDir = STORAGE_PATH.'/cache';
$removed = 0;
if (is_dir($cacheDir)) {
  $it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($cacheDir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
  );
  foreach ($it as $item) {
    $name = $item->getFilename();
    if ($name === '.gitkeep' || $name === '.htaccess') continue;
    if ($item->isDir()) {
      @rmdir($item->getPathname());
    } elseif (@unlink($item->getPathname())) {
      $removed++;
    }
  }
}

$opcacheCleared = false;
if (function_exists('opcache_reset')) {
  $opcacheCleared = @opcache_reset();
}
if (function_exists('pvs_i18n_reset_cache')) {
  pvs_i18n_reset_cache();
}

printf("Cache applicatif vidé : %d fichier(s) supprimé(s) dans storage/cache/ · OPcache CLI : %s\n",
  $removed,
  $opcacheCleared ? 'réinitialisé' : 'non actif en CLI (normal sur hébergement mutualisé)'
);
