<?php
/**
 * Migration versionnée et idempotente : 20261113_seo_a2_auteurs
 * Mission (A2) : Entité Auteurs / Équipe (EEAT), pages /equipe/{slug}, byline et JSON-LD Person.
 *
 * Opérations idempotentes (sans jamais écraser un réglage modifié dans /admin/) :
 *  1. Ajoute `show_authors = false` (désactivé par défaut) dans `settings` uniquement si la clé est absente.
 *  2. Initialise la structure vide `team_authors` (ZÉRO auteur fictif créé).
 *  3. Inscrit la version dans `schema_migrations` lorsque la base SQL est active.
 *
 * Usage :
 *   php scripts/migrate-seo-a2-auteurs.php
 *   php scripts/migrate-seo-a2-auteurs.php --dry-run
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

require dirname(__DIR__).'/src/bootstrap.php';

const A2_MIGRATION_VERSION = '20261113_seo_a2_auteurs';

$args   = $argv ?? [];
$dryRun = in_array('--dry-run', $args, true);

$dbEnabled = cms_db_enabled();
$modeLabel = $dbEnabled ? 'SQL ('.cms_db()->getAttribute(PDO::ATTR_DRIVER_NAME).')' : 'JSON (storage/data/)';
echo '=== Migration '.A2_MIGRATION_VERSION.' · Mode : '.$modeLabel.($dryRun ? ' [DRY-RUN]' : '')." ===\n";

// 1. Interrupteur global show_authors = false par défaut (sans écraser si déjà réglé dans /admin/)
$settings = cms_json('settings.json');
if (!array_key_exists('show_authors', $settings)) {
  $settings['show_authors'] = false;
  if (!$dryRun) {
    cms_save('settings.json', $settings);
  }
  echo '  [+] settings.show_authors = false ajouté (désactivé par défaut)'.($dryRun ? ' (simulation)' : '')."\n";
} else {
  echo '  [=] settings.show_authors déjà défini ('.($settings['show_authors'] ? 'true' : 'false').") — conservé\n";
}

// 2. Structure team_authors vide (aucun auteur fictif créé)
$existingAuthors = cms_json('team_authors.json');
if (!$existingAuthors) {
  if (!$dryRun) {
    cms_save('team_authors.json', ['version' => 1, 'updated_at' => date('Y-m-d H:i:s'), 'items' => []]);
  }
  echo '  [+] team_authors : structure vide initialisée (0 auteur fictif)'.($dryRun ? ' (simulation)' : '')."\n";
} else {
  $cnt = is_array($existingAuthors['items'] ?? null) ? count($existingAuthors['items']) : 0;
  echo "  [=] team_authors : déjà présent ({$cnt} fiche(s) conservée(s))\n";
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
    'version'     => A2_MIGRATION_VERSION,
    'description' => 'Entite Auteur/Equipe (EEAT), /equipe/{slug}, byline article et JSON-LD Person (desactive par defaut)',
  ]);
}

echo "=== Terminé ===\n";
