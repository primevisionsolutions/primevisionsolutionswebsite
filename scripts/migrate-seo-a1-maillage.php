<?php
/**
 * Migration versionnée et idempotente : 20261113_seo_a1_maillage
 * Mission (A1) : Maillage interne bidirectionnel entre services, articles, prototypes et outils.
 *
 * Opérations idempotentes (sans jamais écraser un réglage modifié dans /admin/) :
 *  1. Crée l'enregistrement `seo_links` (ou `storage/data/seo_links.json`) uniquement s'il est absent,
 *     ou complète les clés de service manquantes sans écraser les relations déjà personnalisées.
 *  2. Ajoute `show_related_links = true` dans `settings` uniquement si la clé est absente.
 *  3. Inscrit la version dans `schema_migrations` lorsque la base SQL est active.
 *
 * Usage :
 *   php scripts/migrate-seo-a1-maillage.php
 *   php scripts/migrate-seo-a1-maillage.php --dry-run
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

require dirname(__DIR__).'/src/bootstrap.php';

const A1_MIGRATION_VERSION = '20261113_seo_a1_maillage';

$args   = $argv ?? [];
$dryRun = in_array('--dry-run', $args, true);

$dbEnabled = cms_db_enabled();
$modeLabel = $dbEnabled ? 'SQL ('.cms_db()->getAttribute(PDO::ATTR_DRIVER_NAME).')' : 'JSON (storage/data/)';
echo '=== Migration '.A1_MIGRATION_VERSION.' · Mode : '.$modeLabel.($dryRun ? ' [DRY-RUN]' : '')." ===\n";

// 1. Initialisation non destructive de seo_links
$existingLinks = cms_json('seo_links.json');
$defaults      = pvs_default_seo_links();

if (!$existingLinks) {
  if (!$dryRun) {
    pvs_save_seo_links($defaults);
  }
  echo '  [+] seo_links : initialisé avec le maillage bidirectionnel par défaut'.($dryRun ? ' (simulation)' : '')."\n";
} else {
  $merged  = $existingLinks;
  $changed = false;
  foreach (['service_articles', 'service_examples', 'article_related', 'page_links'] as $section) {
    if (!isset($merged[$section]) || !is_array($merged[$section])) {
      $merged[$section] = $defaults[$section];
      $changed = true;
      continue;
    }
    foreach ($defaults[$section] as $k => $v) {
      if (!array_key_exists($k, $merged[$section])) {
        $merged[$section][$k] = $v;
        $changed = true;
      }
    }
  }
  if ($changed && !$dryRun) {
    pvs_save_seo_links($merged);
  }
  echo '  [=] seo_links : '.($changed ? 'clés manquantes complétées sans écrasement' : 'déjà présent, aucune valeur écrasée')."\n";
}

// 2. Clé show_related_links dans settings (sans écraser si déjà définie)
$settings = cms_json('settings.json');
if (!array_key_exists('show_related_links', $settings)) {
  $settings['show_related_links'] = true;
  if (!$dryRun) {
    cms_save('settings.json', $settings);
  }
  echo '  [+] settings.show_related_links = true ajouté'.($dryRun ? ' (simulation)' : '')."\n";
} else {
  echo '  [=] settings.show_related_links déjà défini ('.($settings['show_related_links'] ? 'true' : 'false').") — conservé\n";
}

// 3. Enregistrement dans schema_migrations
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
    'version'     => A1_MIGRATION_VERSION,
    'description' => 'Maillage interne bidirectionnel éditable (services, articles, prototypes et outils)',
  ]);
}

echo "=== Terminé ===\n";
