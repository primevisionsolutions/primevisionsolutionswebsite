<?php
// Amorçage unique : chemins, chargement du noyau, configuration, variables globales du site.
// À inclure depuis la portée globale (public/index.php, public/admin/*, scripts/*).
if (defined('ROOT_PATH')) return;

define('ROOT_PATH',      dirname(__DIR__));
define('SRC_PATH',       ROOT_PATH.'/src');
define('CONFIG_PATH',    ROOT_PATH.'/config');
define('PUBLIC_PATH',    ROOT_PATH.'/public');
define('VIEWS_PATH',     ROOT_PATH.'/resources/views');
define('PAGES_PATH',     VIEWS_PATH.'/pages');
define('TEMPLATES_PATH', VIEWS_PATH.'/partials');
define('CONTENT_PATH',   ROOT_PATH.'/content');
define('STORAGE_PATH',   ROOT_PATH.'/storage');
define('DATA_DIR',       STORAGE_PATH.'/data');

// Chargement automatique des classes du noyau historique (src/Core/<Classe>.php)
spl_autoload_register(static function (string $c): void {
  if (preg_match('/^[A-Za-z0-9_]+$/', $c) && is_file($f = SRC_PATH.'/Core/'.$c.'.php')) require_once $f;
});
// Version 2 : classes namespacées App\… (PSR-4, src/App/). L'autoloader de Composer est utilisé s'il est
// installé ; sinon un chargeur PSR-4 équivalent prend le relais (l'hébergement n'a pas besoin de vendor/).
if (is_file(ROOT_PATH.'/vendor/autoload.php')) {
  require_once ROOT_PATH.'/vendor/autoload.php';
} else {
  spl_autoload_register(static function (string $c): void {
    if (!str_starts_with($c, 'App\\')) return;
    $rel = str_replace('\\', '/', substr($c, 4));
    if (preg_match('#^[A-Za-z0-9_/]+$#', $rel) && is_file($f = SRC_PATH.'/App/'.$rel.'.php')) require_once $f;
  });
}

require_once SRC_PATH.'/Core/base.php';       // PVS_BASE (sous-dossier local uniquement)
require_once SRC_PATH.'/Core/session.php';    // sessions durcies
require_once SRC_PATH.'/Support/helpers.php'; // e(), photo(), euro(), icon()…
require_once SRC_PATH.'/Cms/cms.php';         // couche CMS (MySQL ou JSON)
require_once SRC_PATH.'/Cms/i18n.php';        // textes du site en base + multilingue
require_once SRC_PATH.'/Cms/blog-data.php';      // articles
require_once SRC_PATH.'/Cms/realisations.php';   // réalisations
require_once SRC_PATH.'/Cms/authors.php';        // auteurs / équipe (A2 — EEAT)
require_once SRC_PATH.'/Cms/internal-links.php'; // maillage interne bidirectionnel (A1)

Security::boot();
$pvsLang = pvs_boot_locale();

// ---- Identité du site : config/site.php + coordonnées éditées dans /admin
$siteDefaults = require CONFIG_PATH.'/site.php';
$siteCfg = cms_json('settings.json');
define('SITE',        (string)$siteDefaults['name']);
define('MAIL',        $siteCfg['email']  ?? $siteDefaults['email']);
define('PHONE',       $siteCfg['phone']  ?? $siteDefaults['phone']);
define('ADDR_STREET', $siteCfg['street'] ?? $siteDefaults['street']);
define('ADDR_CITY',   $siteCfg['city']   ?? $siteDefaults['city']);
// Données structurées : adresse envoyée à Google uniquement si le siège est confirmé (réglage /admin).
define('SCHEMA_WITH_ADDRESS', !empty($siteCfg['schema_address']));
// Mentions légales obligatoires (LCEN art. 6) : renseignées dans /admin « Coordonnées et accès ».
define('LEGAL_FORM',      (string)($siteCfg['legal_form'] ?? ($siteDefaults['legal_form'] ?? '')));
define('LEGAL_CAPITAL',   (string)($siteCfg['legal_capital'] ?? ($siteDefaults['legal_capital'] ?? '')));
define('LEGAL_RCS',       (string)($siteCfg['legal_rcs'] ?? ($siteDefaults['legal_rcs'] ?? '')));
define('LEGAL_PUBLISHER', (string)($siteCfg['legal_publisher'] ?? ($siteDefaults['legal_publisher'] ?? '')));

$social = [];
foreach ($siteDefaults['social'] as $k => [$label, $url]) $social[$k] = [$label, $siteCfg[$k] ?? $url];

// Clés Turnstile : config/app.php (jamais dans le code public)
$appPrivate = app_config();
define('TURNSTILE_SITE',   (string)($appPrivate['turnstile']['site_key'] ?? ''));
define('TURNSTILE_SECRET', (string)($appPrivate['turnstile']['secret_key'] ?? ''));

// ---- Catalogue : config/catalog.php, fusionné clé par clé avec la base (ou JSON local) puis localisé
$__catalog = require CONFIG_PATH.'/catalog.php';
$stored = cms_json('catalog.json');
foreach (['services', 'tarifs'] as $k) {
  if (isset($stored[$k]) && is_array($stored[$k])) {
    foreach ($stored[$k] as $sk => $sv) {
      if (isset($__catalog[$k][$sk])) $__catalog[$k][$sk] = $sv;
    }
  }
}
foreach (['projects', 'faq'] as $k) {
  if (isset($stored[$k]) && is_array($stored[$k])) $__catalog[$k] = $stored[$k];
}
$__rawCatalog = $__catalog; // copie brute (non traduite) accessible par l'administration
$__catalog = pvs_localized_catalog($__catalog, $pvsLang);
['services' => $services, 'slugs' => $slugs, 'tarifs' => $tarifs, 'projects' => $projects, 'faq' => $faq] = $__catalog;
$GLOBALS['__pvs_raw_catalog'] = $__rawCatalog;
unset($__catalog, $__rawCatalog, $stored, $k, $label, $url);
