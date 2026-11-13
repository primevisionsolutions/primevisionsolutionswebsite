<?php
declare(strict_types=1);

/**
 * Orchestrateur idempotent des migrations SEO (A1, A2, A3, A4, B, B2, C).
 *
 * N'altère aucune valeur déjà éditée dans /admin/.
 * Note : le fichier historique `migrate.php` à la racine (restructuration initiale des dossiers)
 * est volontairement conservé intact.
 *
 * Usage :
 *   php scripts/migrate-seo-all.php            (dry-run sur l'ensemble des étapes)
 *   php scripts/migrate-seo-all.php --execute  (exécute toutes les migrations idempotentes)
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("CLI only.\n");
}

$steps = [
  'migrate-seo-a1-maillage.php',
  'migrate-seo-a2-auteurs.php',
  'migrate-seo-a3-cache.php',
  'migrate-seo-a4-titles.php',
  'migrate-seo-b-pages.php',
  'migrate-seo-b2-sync-texts.php',
  'migrate-seo-c-contenus.php',
];

$phpBin = PHP_BINARY ?: 'php';
$extra  = in_array('--execute', $argv ?? [], true) ? ' --execute' : '';

foreach ($steps as $idx => $script) {
  $full = __DIR__.'/'.$script;
  if (!is_file($full)) {
    fwrite(STDERR, "[WARN] Script introuvable : {$full}\n");
    continue;
  }
  echo "\n====================================================================\n";
  echo sprintf("Étape %d/%d : %s%s\n", $idx + 1, count($steps), $script, $extra);
  echo "====================================================================\n";
  require $full;
}
