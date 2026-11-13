<?php
// Génère les versions WebP optimisées (largeur <= 1600 px, qualité ~80, objectif < 150 Ko)
// de tous les visuels de réalisations et logos clients, SANS supprimer ni écraser les PNG/JPG d'origine.
//
// Usage (SSH, depuis la racine du projet) :
//   php scripts/optimize-images.php
//   php scripts/optimize-images.php --realisations-only
// Équivalent sans SSH : bouton « Optimiser les images existantes » dans /admin/clients.php.
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') { http_response_code(404); exit; }
require dirname(__DIR__).'/src/bootstrap.php';
require_once SRC_PATH.'/Support/images.php';

$onlyReal = in_array('--realisations-only', $argv ?? [], true);
$ko = static fn(int $n): string => number_format($n / 1024, 1, ',', ' ').' Ko';

$targets = $onlyReal
  ? [['Réalisations', PUBLIC_PATH.'/assets/img/realisations', IMG_MAX_REALISATION]]
  : [
      ['Logos clients', PUBLIC_PATH.'/assets/img/clients', IMG_MAX_LOGO],
      ['Réalisations',  PUBLIC_PATH.'/assets/img/realisations', IMG_MAX_REALISATION],
    ];

foreach ($targets as [$label, $dir, $max]) {
  $r = pvs_optimize_dir($dir, $max, true);
  printf("%-14s %3d fichier(s) : %s (PNG/JPG conservés) -> %s servis en WebP%s\n",
    $label, $r['files'], $ko($r['before']), $ko($r['after']),
    $r['skipped'] ? " ({$r['skipped']} ignoré(s) : droits d'écriture ou GD absent)" : ''
  );
  foreach ($r['details'] as $d) {
    printf("  - %-72s %4dx%-4d  orig: %9s  webp: %8s\n",
      $d['file'], (int)$d['width'], (int)$d['height'], $ko((int)$d['before']), $ko((int)$d['webp'])
    );
  }
}

