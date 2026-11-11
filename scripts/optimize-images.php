<?php
// Optimise les images déjà téléversées (logos clients + réalisations) : redimensionnement et copies WebP.
// Usage (SSH, depuis la racine du projet) : php scripts/optimize-images.php
// Équivalent sans SSH : bouton « Optimiser les images existantes » dans /admin/clients.php.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/src/bootstrap.php';
require_once SRC_PATH.'/Support/images.php';

$ko = static fn(int $n): string => number_format($n / 1024, 0, ',', ' ').' Ko';
foreach ([
  ['Logos clients', PUBLIC_PATH.'/assets/img/clients', IMG_MAX_LOGO],
  ['Réalisations',  PUBLIC_PATH.'/assets/img/realisations', IMG_MAX_REALISATION],
] as [$label, $dir, $max]) {
  $r = pvs_optimize_dir($dir, $max);
  printf("%-14s %3d fichier(s) : %s -> %s%s\n", $label, $r['files'], $ko($r['before']), $ko($r['after']), $r['skipped'] ? " ({$r['skipped']} ignoré(s) : droits d'écriture)" : '');
}
