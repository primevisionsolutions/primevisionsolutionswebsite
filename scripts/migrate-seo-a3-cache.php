<?php
/**
 * Migration versionnée et idempotente : 20261113_seo_a3_cache
 * Mission (A3) : Cache HTTP des pages publiques en lecture seule, zéro session inutile, CSP sans nonce.
 *
 * Opérations idempotentes (sans jamais écraser un réglage modifié dans /admin/) :
 *  1. Ajoute `enable_public_cache = true` dans `settings` uniquement si la clé est absente.
 *  2. Inscrit la version dans `schema_migrations` lorsque la base SQL est active.
 *
 * Usage :
 *   php scripts/migrate-seo-a3-cache.php
 *   php scripts/migrate-seo-a3-cache.php --dry-run
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

require dirname(__DIR__).'/src/bootstrap.php';

const A3_MIGRATION_VERSION = '20261113_seo_a3_cache';

$args   = $argv ?? [];
$dryRun = in_array('--dry-run', $args, true);

$dbEnabled = cms_db_enabled();
$modeLabel = $dbEnabled ? 'SQL ('.cms_db()->getAttribute(PDO::ATTR_DRIVER_NAME).')' : 'JSON (storage/data/)';
echo '=== Migration '.A3_MIGRATION_VERSION.' · Mode : '.$modeLabel.($dryRun ? ' [DRY-RUN]' : '')." ===\n";

$settings = cms_json('settings.json');
if (!array_key_exists('enable_public_cache', $settings)) {
  $settings['enable_public_cache'] = true;
  if (!$dryRun) {
    cms_save('settings.json', $settings);
  }
  echo '  [+] settings.enable_public_cache = true ajouté'.($dryRun ? ' (simulation)' : '')."\n";
} else {
  echo '  [=] settings.enable_public_cache déjà défini ('.($settings['enable_public_cache'] ? 'true' : 'false').") — conservé\n";
}

if ($dbEnabled && !$dryRun) {
  $db     = cms_db();
  $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
  if ($driver === 'sqlite') {
    $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, description TEXT NOT NULL, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    $st = $db->prepare('INSERT OR IGNORE INTO schema_migrations (version, description) VALUES (:version, :description)');
  } else {
    $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) PRIMARY KEY, description VARCHAR(255) NOT NULL, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $st = $db->prepare('INSERT IGNORE INTO schema_migrations (version, description) VALUES (:version, :description)');
  }
  $st->execute([
    'version'     => A3_MIGRATION_VERSION,
    'description' => 'Cache HTTP pages publiques (public, max-age=300, ETag, Last-Modified, 304) et suppression sessions inutiles',
  ]);
}

echo "=== Terminé ===\n";
