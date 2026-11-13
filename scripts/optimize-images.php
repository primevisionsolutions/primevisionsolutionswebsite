<?php
// Génère les versions WebP optimisées (largeur <= 1600 px, qualité ~80 -> 70 min, objectif < 150 Ko)
// ainsi que les miniatures de partage social JPEG 1200x630 (-og.jpg, qualité ~82, < 200 Ko)
// de tous les visuels de réalisations (et WebP des logos clients), SANS supprimer ni écraser les PNG/JPG d'origine.
// Idempotent : ne reconvertit pas un fichier dont le .webp (et le -og.jpg) est déjà plus récent que la source (sauf --force).
//
// Usage (SSH, depuis la racine du projet) :
//   php scripts/optimize-images.php
//   php scripts/optimize-images.php --realisations-only
//   php scripts/optimize-images.php --force
// Équivalent sans SSH : bouton « Optimiser les images existantes » dans /admin/clients.php.
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }
require dirname(__DIR__).'/src/bootstrap.php';
require_once SRC_PATH.'/Support/images.php';

$args = $argv ?? [];
$onlyReal = in_array('--realisations-only', $args, true);
$force    = in_array('--force', $args, true);
$engine   = pvs_webp_engine();

if ($engine === '') {
  fwrite(STDERR, "ERREUR : ni GD (imagewebp) ni Imagick (format WEBP) ne sont disponibles dans cet environnement PHP.\n");
  exit(1);
}

$ko = static fn(int $n): string => number_format($n / 1024, 1, ',', ' ').' Ko';
printf("Moteur WebP détecté : %s%s\n", strtoupper($engine), $force ? ' (mode --force)' : ' (idempotent par date mtime)');

$targets = $onlyReal
  ? [['Réalisations', PUBLIC_PATH.'/assets/img/realisations', IMG_MAX_REALISATION, true]]
  : [
      ['Logos clients', PUBLIC_PATH.'/assets/img/clients', IMG_MAX_LOGO, false],
      ['Réalisations',  PUBLIC_PATH.'/assets/img/realisations', IMG_MAX_REALISATION, true],
    ];

foreach ($targets as [$label, $dir, $max, $withOg]) {
  $r = pvs_optimize_dir($dir, $max, true, $force, $withOg);
  printf(
    "%-14s %3d fichier(s) [%d converti(s), %d déjà à jour] : %s (PNG/JPG conservés) -> %s servis en WebP%s\n",
    $label,
    $r['files'],
    $r['converted'],
    $r['up_to_date'],
    $ko($r['before']),
    $ko($r['after']),
    $r['skipped'] ? " ({$r['skipped']} ignoré(s) : droits d'écriture ou format)" : ''
  );
  foreach ($r['details'] as $d) {
    $ogInfo = ((int)($d['og_bytes'] ?? 0) > 0) ? '  og(1200x630): '.str_pad($ko((int)$d['og_bytes']), 8, ' ', STR_PAD_LEFT) : '';
    $stTag  = !empty($d['up_to_date']) ? '[à jour]' : '[généré]';
    printf("  %s %-68s %4dx%-4d  orig: %9s  webp: %8s%s\n",
      $stTag, $d['file'], (int)$d['width'], (int)$d['height'], $ko((int)$d['before']), $ko((int)$d['webp']), $ogInfo
    );
  }
}
