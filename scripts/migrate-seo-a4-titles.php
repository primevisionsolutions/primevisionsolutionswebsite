<?php
declare(strict_types=1);

/**
 * Migration idempotente A4 — Titres <title> <= 60 caractères sur les 42 URLs du sitemap :
 * 1. Ajoute la colonne `meta_title` sur `career_offers` (si absente) et pré-remplit les
 *    meta titles <= 60 caractères des offres par défaut uniquement si `meta_title` est vide.
 * 2. Met à jour `meta_title` sur `/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture`
 *    vers `Prototype : site web cabinet d'architecte | Prime Vision` (56 c.) uniquement si
 *    la valeur est vide ou identique à l'ancienne valeur par défaut (63 c.).
 * 3. Met à jour les clés `site_texts` FR > 60 c. (`home.seo.title`, `aud.seo.title`, `msim.seo.title`)
 *    et les éventuelles surcharges `articles.json` uniquement si non modifiées dans `/admin/`.
 *
 * Usage :
 *   php scripts/migrate-seo-a4-titles.php             (dry-run)
 *   php scripts/migrate-seo-a4-titles.php --execute   (écriture)
 */

if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

const MIGRATION_A4_VERSION = '2026_11_13_04_seo_a4_titles';

$execute = in_array('--execute', $argv ?? [], true);
require_once dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT_PATH.'/src/Cms/cms.php';
require_once ROOT_PATH.'/src/Cms/i18n.php';
require_once ROOT_PATH.'/src/Cms/careers.php';
require_once ROOT_PATH.'/src/Cms/realisations.php';

echo "=================================================================\n";
echo " Migration SEO A4 — Titres <= 60 caractères\n";
echo " Mode : ".($execute ? "EXECUTION" : "SIMULATION (dry-run)")."\n";
echo "=================================================================\n";

// 1. Offres d'emploi (/carrieres/*)
careers_ensure_tables();
$careerSeedTitles = [
    'developpeur-full-stack-java-angular' => 'Développeur Java Angular (H/F) à Paris 8e | Prime Vision',
    'developpeur-senior-php-symfony'      => 'Développeur PHP Symfony (H/F) à Paris 8e | Prime Vision',
    'chef-de-projet-digital'              => 'Chef de Projet Digital (H/F) à Paris 8e | Prime Vision',
    'commercial-b2b-solutions-digitales'  => 'Commercial B2B Digital (H/F) à Paris 8e | Prime Vision',
    'teleconseiller-relation-client'      => 'Chargé Relation Client B2B (H/F) à Paris 8e | Prime Vision',
    'designer-ui-ux-product'              => 'Designer UI/UX Product (H/F) à Paris 8e | Prime Vision',
    'data-engineer-ia-automatisation'     => 'Ingénieur Data & IA (H/F) à Paris 8e | Prime Vision',
];

$updatedCareers = 0;
foreach (careers_offers_raw_all(false) as $offer) {
    $slug = (string)($offer['slug'] ?? '');
    if ($slug === '' || trim((string)($offer['meta_title'] ?? '')) !== '') {
        continue;
    }
    $targetMeta = $careerSeedTitles[$slug] ?? careers_seo_title($offer, 'fr');
    $offer['meta_title'] = $targetMeta;
    $updatedCareers++;
    echo "  -> Offre /carrieres/{$slug} : meta_title = \"{$targetMeta}\" (".mb_strlen($targetMeta, 'UTF-8')." c.)\n";
    if ($execute) {
        careers_offer_save($offer, $slug);
    }
}
echo "[1/4] Offres d'emploi mises à jour : {$updatedCareers}.\n";

// 2. Prototype cabinet d'architecture (63 c. -> 56 c.) si non modifié dans /admin/
$archSlug   = 'conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture';
$archTarget = "Prototype : site web cabinet d'architecte | Prime Vision";
$archLegacy = [
    '',
    "Prototype : site web pour cabinet d'architecture | Prime Vision",
    "Prototype : site web pour cabinet d’architecture | Prime Vision",
];
$storedReal = cms_db_enabled() ? cms_records('realisation:') : cms_records('realisations/');
$archUpdated = false;
foreach ($storedReal as $rec) {
    if (!is_array($rec) || ($rec['slug'] ?? '') !== $archSlug) {
        continue;
    }
    $curMeta = trim((string)($rec['meta_title'] ?? ''));
    if (in_array($curMeta, $archLegacy, true)) {
        $rec['meta_title'] = $archTarget;
        $archUpdated = true;
        echo "  -> Prototype {$archSlug} : meta_title = \"{$archTarget}\" (".mb_strlen($archTarget, 'UTF-8')." c.)\n";
        if ($execute) {
            cms_save("realisations/{$archSlug}.json", $rec);
        }
    } else {
        echo "  -> Prototype {$archSlug} : meta_title personnalisé conservé (\"{$curMeta}\").\n";
    }
}
echo "[2/4] Prototype architecture : ".($archUpdated ? 'mis à jour' : 'aucune écriture requise').".\n";

// 3. Textes éditoriaux FR (si présents en base avec leur ancienne valeur par défaut > 60 c.)
$legacyTextMap = [
    'home.seo.title' => [
        'legacy' => ['Agence web TPE et PME : sites, applications et IA | Prime Vision'],
        'target' => 'Agence web à Paris pour TPE et PME | Prime Vision',
    ],
    'aud.seo.title' => [
        'legacy' => ['Audit gratuit de site web : SEO, vitesse, sécurité | Prime Vision'],
        'target' => 'Audit de site internet gratuit en ligne | Prime Vision',
    ],
    'msim.seo.title' => [
        'legacy' => ['Simulateur d’application mobile iOS et Android | Prime Vision', "Simulateur d'application mobile iOS et Android | Prime Vision"],
        'target' => 'Simulateur d’application mobile sur mesure | Prime Vision',
    ],
];
$frDbTexts = pvs_db_texts_for_lang('fr');
$frPatch   = [];
foreach ($legacyTextMap as $tKey => $rule) {
    if (isset($frDbTexts[$tKey]) && in_array(trim((string)$frDbTexts[$tKey]), $rule['legacy'], true)) {
        $frPatch[$tKey] = $rule['target'];
    }
}
if ($frPatch && $execute) {
    pvs_save_site_texts('fr', $frPatch);
}
echo "[3/4] Clés site_texts FR mises à jour : ".count($frPatch).".\n";

// 4. Surcharges éventuelles d'articles dans articles.json
$legacyArticles = [
    'application-sur-mesure-entreprise' => [
        'old' => 'Application sur mesure pour entreprise : le guide | Prime Vision',
        'new' => 'Application sur mesure en entreprise : guide | Prime Vision',
    ],
    'creer-boutique-en-ligne-etapes-budget' => [
        'old' => 'Créer une boutique en ligne : étapes et budget | Prime Vision',
        'new' => 'Créer sa boutique en ligne : budget & étapes | Prime Vision',
    ],
    'chatbot-ia-automatisation-pme' => [
        'old' => 'Chatbot IA et automatisation pour PME : le guide | Prime Vision',
        'new' => 'Chatbot IA et automatisation PME : le guide | Prime Vision',
    ],
    'prix-site-internet-tpe-pme' => [
        'old' => 'Prix d’un site internet pour TPE et PME en 2026 | Prime Vision',
        'new' => 'Prix d’un site internet TPE et PME en 2026 | Prime Vision',
    ],
];
$artOverrides = cms_json('articles.json');
$artPatchCnt  = 0;
if (is_array($artOverrides) && $artOverrides) {
    foreach ($legacyArticles as $aSlug => $pair) {
        if (isset($artOverrides[$aSlug]['title']) && trim((string)$artOverrides[$aSlug]['title']) === $pair['old']) {
            $artOverrides[$aSlug]['title'] = $pair['new'];
            $artPatchCnt++;
        }
    }
    if ($artPatchCnt > 0 && $execute) {
        cms_save('articles.json', $artOverrides);
    }
}
echo "[4/4] Surcharges articles.json mises à jour : {$artPatchCnt}.\n";

if ($execute && cms_db_enabled()) {
    $pdo    = cms_db();
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, description TEXT NOT NULL, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $st = $pdo->prepare('INSERT OR IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `schema_migrations` (`version` VARCHAR(80) NOT NULL PRIMARY KEY, `description` VARCHAR(255) NOT NULL, `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $pdo->prepare('INSERT IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    }
    $st->execute([
        'v' => MIGRATION_A4_VERSION,
        'd' => 'Titres SEO <= 60 caractères (/carrieres/*, prototype architecture et URLs du sitemap)',
    ]);
}
