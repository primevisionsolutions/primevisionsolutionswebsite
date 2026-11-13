<?php
/**
 * Migration versionnée et idempotente : 20261113_bandeau_reassurance
 * Mission (Partie B) : « Bandeau de réassurance » sur la page d'accueil (/)
 *
 * Règles strictes :
 *  - Crée la clé `show_reassurance = true` dans settings UNIQUEMENT si elle est absente
 *    (ne remplace jamais un choix `true` ou `false` déjà enregistré dans /admin/).
 *  - Enregistre `home.reassure.text` en FR, EN et IT UNIQUEMENT si la clé est absente ou vide
 *    (ne remplace jamais un texte personnalisé depuis /admin/).
 *  - Sauvegarde préalable automatique dans storage/backups/ lors d'un changement effectif.
 *
 * Usage :
 *   php scripts/migrate-reassurance-bandeau.php
 *   php scripts/migrate-reassurance-bandeau.php --dry-run
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }

require dirname(__DIR__).'/src/bootstrap.php';

const REASSURE_MIGRATION_VERSION = '20261113_bandeau_reassurance';

$args   = $argv ?? [];
$dryRun = in_array('--dry-run', $args, true);

$dbEnabled = cms_db_enabled();
$modeLabel = $dbEnabled ? 'SQL ('.cms_db()->getAttribute(PDO::ATTR_DRIVER_NAME).')' : 'JSON (storage/data/)';
echo '=== Migration '.REASSURE_MIGRATION_VERSION.' · Mode : '.$modeLabel.($dryRun ? ' [DRY-RUN]' : '')." ===\n";

$curSettings = cms_json('settings.json');
$needSetting = !array_key_exists('show_reassurance', $curSettings);

$defaultTexts = [
  'fr' => pvs_reassurance_default_text('fr'),
  'en' => pvs_reassurance_default_text('en'),
  'it' => pvs_reassurance_default_text('it'),
];
$missingLangs = [];
foreach ($defaultTexts as $lc => $defTxt) {
  $existing = pvs_db_texts_for_lang($lc);
  if (!isset($existing['home.reassure.text']) || trim((string)$existing['home.reassure.text']) === '') {
    $missingLangs[$lc] = $defTxt;
  }
}

if (!$dryRun && ($needSetting || $missingLangs !== [])) {
  $bkpDir = STORAGE_PATH.'/backups';
  if (!is_dir($bkpDir)) @mkdir($bkpDir, 0755, true);
  $bkpFile = $bkpDir.'/bandeau-reassurance-'.date('Ymd-His').'.json';
  @file_put_contents($bkpFile, json_encode([
    'version'   => REASSURE_MIGRATION_VERSION,
    'timestamp' => date('c'),
    'settings'  => $curSettings,
    'texts'     => [
      'fr' => pvs_db_texts_for_lang('fr')['home.reassure.text'] ?? null,
      'en' => pvs_db_texts_for_lang('en')['home.reassure.text'] ?? null,
      'it' => pvs_db_texts_for_lang('it')['home.reassure.text'] ?? null,
    ],
  ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if ($needSetting) {
  echo '  [+] settings.show_reassurance absent -> initialisé à true'.($dryRun ? ' (simulation)' : '')."\n";
  if (!$dryRun) {
    $defaults = require CONFIG_PATH.'/site.php';
    $curSettings += [
      'email'                 => $defaults['email'],
      'phone'                 => $defaults['phone'],
      'street'                => $defaults['street'],
      'city'                  => $defaults['city'],
      'facebook'              => $defaults['social']['facebook'][1] ?? '',
      'instagram'             => $defaults['social']['instagram'][1] ?? '',
      'linkedin'              => $defaults['social']['linkedin'][1] ?? '',
      'schema_address'        => true,
      'show_clients'          => false,
      'show_prototype_notice' => true,
    ];
    $curSettings['show_reassurance'] = true;
    if (!cms_save('settings.json', $curSettings)) {
      fwrite(STDERR, "Erreur : impossible d'enregistrer settings.json.\n");
      exit(1);
    }
  }
} else {
  echo '  [=] settings.show_reassurance déjà présent ('.($curSettings['show_reassurance'] ? 'true' : 'false').") -> conservé tel quel\n";
}

foreach ($defaultTexts as $lc => $defTxt) {
  if (isset($missingLangs[$lc])) {
    echo "  [+] site_texts[{$lc}]['home.reassure.text'] absent -> initialisé".($dryRun ? ' (simulation)' : '')."\n";
    if (!$dryRun) {
      // En mode JSON sans table SQL, le registre config/site-texts*.php fournit déjà le texte par défaut ;
      // on n'écrit en base SQL que si la base SQL est active, ou en JSON si un fichier i18n existe déjà.
      if ($dbEnabled || is_file(DATA_DIR."/i18n/texts-{$lc}.json")) {
        if (!pvs_save_site_texts($lc, ['home.reassure.text' => $defTxt])) {
          fwrite(STDERR, "Erreur : impossible d'enregistrer home.reassure.text ({$lc}).\n");
          exit(1);
        }
      }
    }
  } else {
    echo "  [=] site_texts[{$lc}]['home.reassure.text'] déjà renseigné -> conservé tel quel\n";
  }
}

if (!$dryRun && $dbEnabled) {
  try {
    $db = cms_db();
    $driver = (string)$db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
      $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, description TEXT NOT NULL, applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
      $st = $db->prepare('INSERT OR IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    } else {
      $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) PRIMARY KEY, description VARCHAR(255) NOT NULL, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
      $st = $db->prepare('INSERT IGNORE INTO schema_migrations (version, description) VALUES (:v, :d)');
    }
    $st->execute([
      'v' => REASSURE_MIGRATION_VERSION,
      'd' => 'Bandeau de réassurance page d’accueil : setting show_reassurance activé par défaut et textes FR/EN/IT',
    ]);
  } catch (Throwable $e) {
    fwrite(STDERR, 'Avertissement schema_migrations : '.$e->getMessage()."\n");
  }
}

echo "Migration ".REASSURE_MIGRATION_VERSION." terminée avec succès.\n";
