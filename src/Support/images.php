<?php
declare(strict_types=1);

// Optimisation des images téléversées (logos clients, réalisations) avec GD ou Imagick :
// - création d'une version WebP voisine (largeur <= 1600 px, qualité ~80, descente jusqu'à 70 min si > 150 Ko),
//   servie automatiquement via <picture class="pic-c"> par les gabarits du site ;
// - création d'une variante de partage social JPEG 1200x630 (-og.jpg, qualité ~82, < 200 Ko) pour og:image / twitter:image ;
// - conservation intégrale des PNG / JPG d'origine (jamais supprimés ni écrasés).

const IMG_MAX_LOGO          = 480;         // logos clients : affichés à ~160 px de large (x3 écrans Retina)
const IMG_MAX_REALISATION   = 1600;        // visuels de réalisations : largeur maximale 1600 px
const IMG_WEBP_QUALITY      = 80;
const IMG_WEBP_MIN_QUALITY  = 70;
const IMG_JPEG_QUALITY      = 82;
const IMG_WEBP_TARGET_BYTES = 150 * 1024;  // objectif < 150 Ko par fichier WebP
const IMG_OG_WIDTH          = 1200;
const IMG_OG_HEIGHT         = 630;
const IMG_OG_QUALITY        = 82;
const IMG_OG_TARGET_BYTES   = 200 * 1024;  // objectif < 200 Ko pour og:image JPEG

/** @deprecated Utiliser \App\Support\ImageOptimizer::webpEngine(). */
function pvs_webp_engine(): string  { return \App\Support\ImageOptimizer::webpEngine(); }

/** @deprecated Utiliser \App\Support\ImageOptimizer::ogJpgPath(). */
function pvs_og_jpg_path(string $srcPath): string  { return \App\Support\ImageOptimizer::ogJpgPath($srcPath); }

/** @deprecated Utiliser \App\Support\ImageOptimizer::generateOgJpeg(). */
function pvs_generate_og_jpeg(string $srcPath, ?string $destPath = null, bool $force = false): array  { return \App\Support\ImageOptimizer::generateOgJpeg($srcPath, $destPath, $force); }

/** @deprecated Utiliser \App\Support\ImageOptimizer::optimize(). */
function pvs_optimize_image(string $path, int $maxWidth, bool $preserveOriginal = true, bool $force = true, bool $withOg = false): array  { return \App\Support\ImageOptimizer::optimize($path, $maxWidth, $preserveOriginal, $force, $withOg); }

/** @deprecated Utiliser \App\Support\ImageOptimizer::optimizeDirectory(). */
function pvs_optimize_dir(string $dir, int $maxWidth, bool $preserveOriginal = true, bool $force = false, bool $withOg = false): array  { return \App\Support\ImageOptimizer::optimizeDirectory($dir, $maxWidth, $preserveOriginal, $force, $withOg); }
