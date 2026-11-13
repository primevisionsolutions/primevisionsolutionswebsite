<?php
declare(strict_types=1);

/**
 * Migration idempotente Partie B — Optimisation des 12 pages commerciales FR :
 * - Initialise l'interrupteur `show_seo_editorial_blocks = true` dans `settings.json` s'il est absent.
 * - Met à jour dans `site_texts` (langue `fr`) uniquement les clés qui sont encore égales à
 *   leur ancienne valeur d'origine, sans jamais écraser les modifications faites dans `/admin/`.
 *
 * Usage :
 *   php scripts/migrate-seo-b-pages.php             (dry-run)
 *   php scripts/migrate-seo-b-pages.php --execute   (écriture)
 */

if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

const MIGRATION_B_VERSION = '2026_11_13_05_seo_b_commercial_pages';

$execute = in_array('--execute', $argv ?? [], true);
require_once dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT_PATH.'/src/Cms/cms.php';
require_once ROOT_PATH.'/src/Cms/i18n.php';

echo "=================================================================\n";
echo " Migration SEO Partie B — 12 pages commerciales FR\n";
echo " Mode : ".($execute ? "EXECUTION" : "SIMULATION (dry-run)")."\n";
echo "=================================================================\n";

// 1. Interrupteur show_seo_editorial_blocks (sans écraser s'il existe déjà)
$curSettings = cms_json('settings.json');
if (!array_key_exists('show_seo_editorial_blocks', $curSettings)) {
    echo "[1/2] Initialisation show_seo_editorial_blocks = true.\n";
    if ($execute) {
        pvs_save_trust_settings(['show_seo_editorial_blocks' => true]);
    }
} else {
    echo "[1/2] show_seo_editorial_blocks déjà défini : conservé.\n";
}

// 2. Mise à niveau idempotente des clés site_texts FR uniquement si égales aux anciens textes par défaut
$legacyMap = [
    'home.seo.desc' => [
        'old' => ['Agence digitale à Paris pour TPE et PME : création de site internet professionnel, application web sur mesure, boutique en ligne, chatbot IA et automatisation.'],
        'new' => 'Agence web à Paris pour TPE et PME : sites internet, applications métiers et chatbots IA, à tarifs publiés. Demandez votre devis gratuit sans engagement.',
    ],
    'home.hero.h1' => [
        'old' => ['Sites internet, applications sur mesure et chatbots IA pour TPE et PME.'],
        'new' => 'Agence web à Paris pour TPE et PME : sites internet, applications et IA',
    ],
    'home.hero.lead' => [
        'old' => ['Des solutions digitales concrètes pour attirer de nouveaux clients et automatiser vos tâches métiers. Un seul interlocuteur, des tarifs annoncés.'],
        'new' => 'Depuis nos bureaux de Paris 8e, nous accompagnons les TPE et PME partout en France pour attirer des clients et automatiser leurs tâches métiers. Un seul interlocuteur, des tarifs annoncés.',
    ],
    'home.exp.h2' => [
        'old' => ['Nos expertises digitales pour développer votre activité'],
        'new' => 'Nos expertises d’agence web au service des TPE et PME',
    ],
    'svc.seo.title' => [
        'old' => ['Services digitaux : web, mobile, data et IA | Prime Vision'],
        'new' => 'Services web, mobile, data et IA pour PME | Prime Vision',
    ],
    'svc.seo.desc' => [
        'old' => ['Nos services pour TPE et PME : sites internet, applications mobiles iOS/Android, applications sur mesure, data et BI, chatbots IA et maintenance.'],
        'new' => 'Sites internet, boutiques en ligne, applications web et mobiles, BI et chatbots IA : découvrez tous nos services pour PME. Demandez un devis écrit gratuit.',
    ],
    'svc.h1' => [
        'old' => ['Services digitaux pour entreprises : sites web, apps mobiles, Data & IA'],
        'new' => 'Nos services web pour PME : sites internet, applications mobiles, data et IA',
    ],
    'svc.lead' => [
        'old' => ['Un interlocuteur unique, des prix de départ publiés et un devis écrit sans engagement. Du site vitrine professionnel à l’automatisation de vos processus métiers.'],
        'new' => 'Des services pensés pour les dirigeants de PME : un interlocuteur unique, des prix de départ publiés et un devis écrit sans engagement, du site vitrine professionnel à l’automatisation métier.',
    ],
    'svc.over.h2' => [
        'old' => ['Des solutions concrètes pour chaque enjeu numérique de votre PME'],
        'new' => 'Des services web pour chaque enjeu numérique de votre PME',
    ],
    'trf.seo.title' => [
        'old' => ['Tarifs site web, application et chatbot IA | Prime Vision'],
        'new' => 'Tarifs création site internet et application | Prime Vision',
    ],
    'trf.seo.desc' => [
        'old' => ['Tarifs indicatifs HT : site internet professionnel, boutique en ligne, application sur mesure, chatbot IA et maintenance. Devis gratuit.'],
        'new' => 'Tarifs de création de site internet, e-commerce, application et chatbot IA : prix de départ HT publiés. Simulez votre budget ou demandez un devis.',
    ],
    'trf.h1_1' => [
        'old' => ['Tarifs de création de site web, boutique en ligne, application et'],
        'new' => 'Tarifs de création de site internet, boutique en ligne, application et',
    ],
    'trf.lead' => [
        'old' => ['Des prix clairs, dès le départ. Chaque formule indique un prix de départ HT et un délai indicatif. Votre devis écrit fixe le prix exact, sans engagement.'],
        'new' => 'Des prix clairs dès le départ pour votre site internet, votre logiciel métier ou votre assistant IA : chaque formule affiche un prix de départ HT et un délai indicatif, puis votre devis écrit fixe le prix exact, sans engagement.',
    ],
    'trf.fac.h2' => [
        'old' => ['Ce qui fait varier le prix d’un projet'],
        'new' => 'Ce qui fait varier le prix d’un site internet ou d’une application',
    ],
    'aud.seo.desc' => [
        'old' => ['Analysez gratuitement votre site en quelques secondes : score sur 100, vitesse, référencement SEO, sécurité HTTPS, mobile et rapport PDF.'],
        'new' => 'Audit de site internet gratuit en ligne : score sur 100, SEO, vitesse, sécurité HTTPS et mobile, avec rapport PDF immédiat. Testez votre site maintenant.',
    ],
    'aud.h1_1' => [
        'old' => ['Auditez gratuitement votre site web et obtenez votre'],
        'new' => 'Faites l’audit gratuit de votre site internet et obtenez votre',
    ],
    'aud.lead' => [
        'old' => ['Entrez l’adresse de votre site : en quelques secondes, nous analysons sa vitesse, son référencement Google, sa sécurité HTTPS/RGPD, son adaptation mobile et sa capacité à convertir vos visiteurs.'],
        'new' => 'Entrez l’adresse de votre site : cet audit gratuit analyse en quelques secondes son référencement Google, sa vitesse serveur, sa sécurité HTTPS/RGPD, son affichage mobile et sa capacité à convertir.',
    ],
];

$frDb  = pvs_db_texts_for_lang('fr');
$patch = [];
foreach ($legacyMap as $k => $rule) {
    if (isset($frDb[$k]) && in_array(trim((string)$frDb[$k]), $rule['old'], true)) {
        $patch[$k] = $rule['new'];
    }
}
if ($patch && $execute) {
    pvs_save_site_texts('fr', $patch);
}
echo "[2/2] Clés site_texts FR mises à jour (sans écraser l'admin) : ".count($patch).".\n";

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
        'v' => MIGRATION_B_VERSION,
        'd' => 'Optimisation SEO des 12 pages commerciales FR et enrichissement éditorial',
    ]);
}
