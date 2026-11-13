<?php
/**
 * Migration versionnée et idempotente : 20261113_seo_etape3_indexation
 * Mission (Partie C) : Concentrer l'indexation Google sur les pages françaises
 *
 * Opérations idempotentes (sans jamais écraser un réglage déjà modifié dans /admin/) :
 *  1. S'assure que `site_languages.is_indexable` existe (1 sur FR / langue principale,
 *     0 par défaut sur les langues secondaires nouvellement migrées).
 *  2. Backfille `career_offers.updated_at` avec `published_at` uniquement sur les offres
 *     auto-initialisées non modifiées depuis leur création (afin que /sitemap.xml expose
 *     leurs vraies dates au lieu d'une date de déploiement uniforme).
 *  3. Inscrit la version dans `schema_migrations`.
 *
 * Usage :
 *   php scripts/migrate-seo-etape3-indexation.php
 *   php scripts/migrate-seo-etape3-indexation.php --dry-run
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

require dirname(__DIR__).'/src/bootstrap.php';
require_once SRC_PATH.'/Cms/careers.php';

const ETAPE3_MIGRATION_VERSION = '20261113_seo_etape3_indexation';

$args   = $argv ?? [];
$dryRun = in_array('--dry-run', $args, true);

$dbEnabled = cms_db_enabled();
$modeLabel = $dbEnabled ? 'SQL ('.cms_db()->getAttribute(PDO::ATTR_DRIVER_NAME).')' : 'JSON (storage/data/)';
echo '=== Migration '.ETAPE3_MIGRATION_VERSION.' · Mode : '.$modeLabel.($dryRun ? ' [DRY-RUN]' : '')." ===\n";

if ($dbEnabled) {
  $db     = cms_db();
  $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);

  // 1. Colonne is_indexable sur site_languages (créée automatiquement par pvs_i18n_ensure_tables() si absente)
  pvs_i18n_ensure_tables();
  $rows = $db->query('SELECT code, is_default, is_active, is_indexable FROM site_languages ORDER BY is_default DESC, sort_order ASC')->fetchAll();
  foreach ($rows as $r) {
    $c = (string)$r['code'];
    echo sprintf(
      "  [=] site_languages[%s] : active=%d, indexable=%d%s\n",
      $c,
      (int)$r['is_active'],
      (int)$r['is_indexable'],
      ((int)$r['is_default'] === 1 || $c === 'fr') ? ' (langue principale)' : ' (conservé sans écrasement)'
    );
  }
  if (!$dryRun) {
    $db->exec($driver === 'sqlite'
      ? 'UPDATE site_languages SET is_indexable = 1 WHERE (is_default = 1 OR code = "fr") AND is_indexable = 0'
      : "UPDATE site_languages SET is_indexable = 1 WHERE (is_default = 1 OR code = 'fr') AND is_indexable = 0");
  }

  // 2. Backfill non destructif de career_offers.updated_at sur les offres auto-initialisées non éditées
  $fixedOffers = 0;
  if (careers_ensure_tables()) {
    $offers = $db->query('SELECT id, slug, published_at, created_at, updated_at FROM career_offers')->fetchAll();
    $stUpdOffer = !$dryRun
      ? $db->prepare('UPDATE career_offers SET created_at = :created_at, updated_at = :updated_at WHERE id = :id')
      : null;
    foreach ($offers as $of) {
      $pub = trim((string)($of['published_at'] ?? ''));
      $ca  = strtotime((string)($of['created_at'] ?? '')) ?: 0;
      $ua  = strtotime((string)($of['updated_at'] ?? '')) ?: 0;
      $updDay = substr((string)($of['updated_at'] ?? ''), 0, 10);
      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $pub) && $ca > 0 && $ua > 0 && abs($ua - $ca) <= 2 && strcmp($updDay, $pub) > 0) {
        $fixedOffers++;
        if ($stUpdOffer !== null) {
          $ts = $pub.' 09:00:00';
          $stUpdOffer->execute([
            'created_at' => $ts,
            'updated_at' => $ts,
            'id'         => (int)$of['id'],
          ]);
        }
      }
    }
  }
  echo "  [+] career_offers : {$fixedOffers} offre(s) initialisée(s) recalée(s) sur leur published_at".($dryRun ? ' (simulation)' : '')."\n";

  // 3. Enregistrement dans schema_migrations
  if (!$dryRun) {
    if ($driver === 'sqlite') {
      $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, description TEXT NOT NULL, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
      $st = $db->prepare('INSERT OR IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    } else {
      $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) PRIMARY KEY, description VARCHAR(255) NOT NULL, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
      $st = $db->prepare('INSERT IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    }
    $st->execute([
      'v' => ETAPE3_MIGRATION_VERSION,
      'd' => 'Indexation par langue (is_indexable=0 par défaut sur langues secondaires), vraies dates lastmod et suppression Accept-Language',
    ]);
  }
} else {
  // Mode JSON (storage/data/)
  if (is_file(DATA_DIR.'/i18n/languages.json')) {
    $j = cms_json('i18n/languages.json');
    $changed = false;
    if (isset($j['items']) && is_array($j['items'])) {
      foreach ($j['items'] as &$item) {
        if (!is_array($item)) continue;
        $c = strtolower(trim((string)($item['code'] ?? '')));
        if (!array_key_exists('is_indexable', $item)) {
          $item['is_indexable'] = ($c === 'fr' || !empty($item['is_default']));
          $changed = true;
        }
      }
      unset($item);
    }
    if ($changed && !$dryRun) {
      cms_save('i18n/languages.json', $j);
    }
    echo '  [=] i18n/languages.json : '.($changed ? 'clé is_indexable ajoutée sans écrasement' : 'déjà à jour')."\n";
  } else {
    echo "  [=] Mode JSON sans i18n/languages.json : seul FR est actif et indexable par défaut\n";
  }

  $offersDir = STORAGE_PATH.'/data/careers/offers';
  $fixedJson = 0;
  if (is_dir($offersDir)) {
    $seedDates = [];
    foreach (careers_seed_catalog() as $so) {
      if (!empty($so['slug']) && !empty($so['published_at'])) {
        $seedDates[(string)$so['slug']] = (string)$so['published_at'];
      }
    }
    foreach (glob($offersDir.'/*.json') ?: [] as $ofFile) {
      $d = json_decode((string)@file_get_contents($ofFile), true);
      if (!is_array($d)) continue;
      $sl  = (string)($d['slug'] ?? '');
      $pub = (string)($d['published_at'] ?? '');
      $upd = substr((string)($d['updated_at'] ?? ''), 0, 10);
      if (isset($seedDates[$sl]) && $pub === $seedDates[$sl] && $upd === date('Y-m-d') && strcmp($upd, $pub) > 0) {
        $d['updated_at'] = $pub.' 09:00:00';
        if (!$dryRun) {
          @file_put_contents($ofFile, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
        $fixedJson++;
      }
    }
  }
  echo "  [+] Offres JSON recalées sur published_at : {$fixedJson}\n";
}

echo 'Migration '.ETAPE3_MIGRATION_VERSION." terminée avec succès.\n";
