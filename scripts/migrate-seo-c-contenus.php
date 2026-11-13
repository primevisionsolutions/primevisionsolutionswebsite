<?php
declare(strict_types=1);

/**
 * Migration SEO — PARTIE C : Pages sectorielles (C1), page locale légitime (C2) & 4 articles en brouillon (C3).
 *
 * Script 100 % idempotent :
 *  - N'écrase JAMAIS une page ou un article déjà modifié ou publié depuis /admin/.
 *  - Initialise les 5 pages C1/C2 en statut "draft" (HTTP 404 public, absentes de /sitemap.xml et des menus)
 *    si la clé `page:<slug>` n'existe pas encore.
 *  - Vérifie l'enregistrement par défaut en brouillon des 4 articles C3 sans annuler une publication manuelle.
 *  - Compatible SQLite et MySQL/MariaDB (PDO::ATTR_EMULATE_PREPARES = false : paramètres nommés distincts).
 *
 * Usage :
 *   php scripts/migrate-seo-c-contenus.php            (dry-run par défaut)
 *   php scripts/migrate-seo-c-contenus.php --execute  (applique les écritures)
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("CLI only.\n");
}

$execute = in_array('--execute', $argv ?? [], true);
require_once dirname(__DIR__).'/src/bootstrap.php';

echo "=== Migration SEO C (Nouveaux contenus en brouillon : C1, C2, C3) ===\n";
echo 'Mode : '.($execute ? 'EXECUTE (écriture active)' : 'DRY-RUN (aucune écriture, passer --execute pour appliquer)')."\n";
echo 'Stockage CMS actif : '.(cms_db_enabled() ? 'Base SQL (cms_records)' : 'Fichiers JSON (storage/data)')."\n\n";

$readRawRecord = static function (string $file): ?array {
  if (cms_db_enabled()) {
    $st = cms_db()->prepare('SELECT record_value FROM cms_records WHERE record_key = :rk LIMIT 1');
    $st->execute(['rk' => cms_key($file)]);
    $raw = $st->fetchColumn();
    if (!is_string($raw) || $raw === '') return null;
    $dec = json_decode($raw, true);
    return is_array($dec) ? $dec : null;
  }
  $full = DATA_DIR.'/'.$file;
  if (!is_file($full)) return null;
  $dec = json_decode((string)@file_get_contents($full), true);
  return is_array($dec) ? $dec : null;
};

// 1. Pages C1 (sectorielles) et C2 (agence web Paris)
$seedFiles = glob(CONTENT_PATH.'/pages/*.php') ?: [];
sort($seedFiles);
foreach ($seedFiles as $sf) {
  $sp = include $sf;
  if (!is_array($sp) || empty($sp['slug'])) continue;
  $slug = (string)$sp['slug'];
  $relFile = 'pages/'.$slug.'.json';
  $existing = $readRawRecord($relFile);
  if ($existing !== null) {
    echo "[SKIP] page:{$slug} déjà présente dans le stockage CMS (statut actuel : ".($existing['status'] ?? 'published').").\n";
    continue;
  }
  $payload = $sp;
  unset($payload['_src']);
  $payload['status'] = 'draft';
  $payload['menu']   = false;
  echo "[INIT] page:{$slug} initialisée en statut 'draft' (titre : ".mb_strlen((string)$payload['title'])." c.).\n";
  if ($execute) {
    cms_save($relFile, $payload);
  }
}

// 2. Articles C3 en brouillon par défaut
$c3Slugs = [
  'site-vitrine-ou-site-ecommerce',
  'wordpress-ou-site-sur-mesure-pme',
  'combien-coute-chatbot-ia-pme',
  'flutter-ou-react-native-application-mobile',
];
$hidden   = $readRawRecord('hidden.json');
$pubSeeds = $readRawRecord('published_seeds.json');
if (!is_array($hidden)) {
  $hidden = cms_json('hidden.json');
  if (!is_array($hidden)) $hidden = ['optimiser-vos-videos'];
}
if (!is_array($pubSeeds)) $pubSeeds = [];

$hiddenChanged = false;
foreach ($c3Slugs as $aSlug) {
  $converted = $readRawRecord('articles/'.$aSlug.'.json');
  if ($converted !== null) {
    echo "[SKIP] article:{$aSlug} déjà converti dans /admin/articles.php (non modifié).\n";
    continue;
  }
  if (in_array($aSlug, $pubSeeds, true)) {
    echo "[SKIP] article:{$aSlug} déjà rendu public depuis /admin/articles.php.\n";
    continue;
  }
  if (!in_array($aSlug, $hidden, true)) {
    $hidden[] = $aSlug;
    $hiddenChanged = true;
    echo "[INIT] article:{$aSlug} ajouté à hidden.json (brouillon par défaut).\n";
  } else {
    echo "[OK]   article:{$aSlug} déjà marqué en brouillon.\n";
  }
}

if ($hiddenChanged && $execute) {
  cms_save('hidden.json', array_values(array_unique($hidden)));
}

echo "\nTerminé.\n";
