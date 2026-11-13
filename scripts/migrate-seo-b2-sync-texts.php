<?php
declare(strict_types=1);

/**
 * Migration idempotente B2 — Synchronisation des textes FR pré-enregistrés en base.
 *
 * Pourquoi : l'ouverture de /admin/texts.php (ou /admin/languages.php) copie en base (`site_texts`)
 * toutes les valeurs par défaut FR de config/site-texts.php et de content/services-content.php
 * (clés `svcd.*`). Ces copies priment ensuite sur les fichiers. Sans cette migration, les
 * améliorations SEO de la Partie B (titres, méta-descriptions, H1, textes des 8 pages services)
 * ne s'afficheraient pas en production.
 *
 * Règle de sûreté : une clé n'est mise à jour QUE si sa valeur en base est strictement égale à une
 * ancienne valeur par défaut connue (database/seo-legacy-fr-defaults.json, construit à partir de TOUTES
 * les versions de config/site-texts.php et content/services-content.php de l'historique git). Toute valeur modifiée à la
 * main dans /admin/ est conservée telle quelle. Relançable sans risque.
 *
 * Usage :
 *   php scripts/migrate-seo-b2-sync-texts.php             (simulation)
 *   php scripts/migrate-seo-b2-sync-texts.php --execute   (écriture)
 */

if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

const MIGRATION_B2_VERSION = '2026_11_13_06_seo_b2_sync_fr_texts';

$execute = in_array('--execute', $argv ?? [], true);
require_once dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT_PATH.'/src/Cms/cms.php';
require_once ROOT_PATH.'/src/Cms/i18n.php';

echo "=================================================================\n";
echo " Migration SEO B2 — Synchronisation des textes FR en base\n";
echo " Mode : ".($execute ? "EXECUTION" : "SIMULATION (dry-run)")."\n";
echo "=================================================================\n";

$legacyFile = ROOT_PATH.'/database/seo-legacy-fr-defaults.json';
$legacy = is_file($legacyFile) ? json_decode((string)file_get_contents($legacyFile), true) : null;
if (!is_array($legacy)) {
    fwrite(STDERR, "ERREUR : fichier des anciennes valeurs introuvable ou invalide : {$legacyFile}\n");
    return;
}

// Valeurs par défaut FR actuelles (fichiers du dépôt).
$current = [];
foreach (pvs_texts_flat_defs() as $k => $meta) {
    if (isset($meta['fr']) && is_string($meta['fr']) && $meta['fr'] !== '') $current[$k] = $meta['fr'];
}
$svc = [];
require CONTENT_PATH.'/services-content.php';
foreach ($svc as $code => $c) {
    foreach (['title', 'desc', 'h1', 'h2', 'imgAlt'] as $f) {
        if (!empty($c[$f]) && is_string($c[$f])) $current["svcd.$code.$f"] = $c[$f];
    }
    foreach (($c['intro'] ?? []) as $i => $p) $current["svcd.$code.intro.$i"] = (string)$p;
    foreach (($c['who'] ?? []) as $i => $w) $current["svcd.$code.who.$i"] = (string)$w;
    foreach (($c['inc'] ?? []) as $i => $pair) { $current["svcd.$code.inc.$i.t"] = (string)$pair[0]; $current["svcd.$code.inc.$i.d"] = (string)$pair[1]; }
    foreach (($c['how'] ?? []) as $i => $pair) { $current["svcd.$code.how.$i.t"] = (string)$pair[0]; $current["svcd.$code.how.$i.d"] = (string)$pair[1]; }
    foreach (($c['faq'] ?? []) as $i => $qa) { $current["svcd.$code.faq.$i.q"] = (string)$qa[0]; $current["svcd.$code.faq.$i.a"] = (string)$qa[1]; }
}

if (!cms_db_enabled()) {
    echo "Base de données non configurée : rien à synchroniser (les fichiers font foi).\n";
    return;
}

$frDb = pvs_db_texts_for_lang('fr');
$patch = [];
$kept  = [];
foreach ($legacy as $key => $oldValues) {
    if (!isset($current[$key]) || !isset($frDb[$key]) || !is_array($oldValues)) continue;
    $dbVal = (string)$frDb[$key];
    if ($dbVal === $current[$key]) continue;
    if (in_array($dbVal, $oldValues, true)) {
        $patch[$key] = $current[$key];
    } else {
        $kept[$key] = $dbVal;
    }
}

echo sprintf("Clés à mettre à jour (encore à leur ancienne valeur par défaut) : %d\n", count($patch));
foreach (array_keys($patch) as $k) echo "  - {$k}\n";
echo sprintf("Clés conservées (valeur inconnue, donc considérée comme modifiée à la main dans /admin/) : %d\n", count($kept));
foreach ($kept as $k => $v) {
    echo "  = {$k} : « ".mb_substr(str_replace(["\r", "\n"], ' ', $v), 0, 90).(mb_strlen($v) > 90 ? '…' : '')." »\n";
}

if ($execute && $patch) {
    if (!pvs_save_site_texts('fr', $patch)) {
        fwrite(STDERR, "ERREUR : écriture en base impossible (voir le journal PHP).\n");
        return;
    }
    if (class_exists('HttpCache')) HttpCache::purge();
}

if ($execute) {
    $pdo    = cms_db();
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, description TEXT NOT NULL, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $st = $pdo->prepare('INSERT OR IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `schema_migrations` (`version` VARCHAR(80) NOT NULL PRIMARY KEY, `description` VARCHAR(255) NOT NULL, `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    }
    $st->execute(['v' => MIGRATION_B2_VERSION, 'd' => 'Synchronisation des textes FR pré-enregistrés avec les nouvelles valeurs SEO']);
    echo "Migration enregistrée.\n";
}
