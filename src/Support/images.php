<?php
declare(strict_types=1);

// Optimisation des images téléversées (logos clients, réalisations) avec GD :
// redimensionnement à une taille d'affichage raisonnable + création d'une copie WebP voisine
// (servie automatiquement via <picture> par les gabarits du site).

const IMG_MAX_LOGO        = 480;  // logos clients : affichés à ~160 px de large (x3 écrans Retina)
const IMG_MAX_REALISATION = 1600; // visuels de réalisations : pleine largeur de contenu
const IMG_WEBP_QUALITY    = 80;
const IMG_JPEG_QUALITY    = 82;

/**
 * Redimensionne l'image si elle dépasse $maxSide (plus grand côté), la réenregistre dans son format
 * d'origine et écrit une version .webp à côté. Ne fait rien si GD est absent ou si le fichier est illisible.
 *
 * @return array{ok:bool,before:int,after:int,webp:int,resized:bool}
 */
function pvs_optimize_image(string $path, int $maxSide): array {
  $res = ['ok' => false, 'before' => (int)@filesize($path), 'after' => 0, 'webp' => 0, 'resized' => false];
  if (!extension_loaded('gd') || !is_file($path) || !is_writable($path)) return $res;
  $info = @getimagesize($path);
  if (!is_array($info) || empty($info[0]) || empty($info[1])) return $res;
  [$w, $h, $type] = [(int)$info[0], (int)$info[1], (int)$info[2]];
  if ($w > 8000 || $h > 8000) return $res;

  $src = match ($type) {
    IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
    IMAGETYPE_PNG  => @imagecreatefrompng($path),
    IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
    default        => false,
  };
  if (!$src) return $res;

  $alpha = $type !== IMAGETYPE_JPEG;
  $scale = min(1.0, $maxSide / max($w, $h));
  $img = $src;
  if ($scale < 1.0) {
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $img = imagecreatetruecolor($nw, $nh);
    if ($alpha) {
      imagealphablending($img, false);
      imagesavealpha($img, true);
      imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
    }
    imagecopyresampled($img, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($src);
    $res['resized'] = true;
  } elseif ($alpha) {
    imagealphablending($img, false);
    imagesavealpha($img, true);
  }

  // Réécriture de l'original (seulement si redimensionné : on ne dégrade pas une image déjà adaptée)
  if ($res['resized']) {
    $tmp = $path.'.tmp';
    $written = match ($type) {
      IMAGETYPE_JPEG => imagejpeg($img, $tmp, IMG_JPEG_QUALITY),
      IMAGETYPE_PNG  => imagepng($img, $tmp, 9),
      IMAGETYPE_WEBP => imagewebp($img, $tmp, IMG_WEBP_QUALITY),
      default        => false,
    };
    clearstatcache(true, $tmp);
    // Remplace l'original seulement s'il est réellement plus léger (un PNG déjà optimisé en palette
    // peut grossir une fois réencodé en couleurs vraies par GD).
    if ($written && filesize($tmp) > 0 && filesize($tmp) < $res['before']) rename($tmp, $path); else @unlink($tmp);
  }
  clearstatcache(true, $path);
  $res['after'] = (int)@filesize($path);

  // Copie WebP voisine pour les formats JPEG/PNG
  if ($type !== IMAGETYPE_WEBP && function_exists('imagewebp')) {
    $webp = (string)preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $path);
    $prev = is_file($webp) ? (int)filesize($webp) : 0;
    if ($webp !== $path && imagewebp($img, $webp.'.tmp', IMG_WEBP_QUALITY)) {
      clearstatcache(true, $webp.'.tmp');
      $new = (int)@filesize($webp.'.tmp');
      if ($new > 0 && ($prev === 0 || $new < $prev)) { rename($webp.'.tmp', $webp); $res['webp'] = $new; }
      else { @unlink($webp.'.tmp'); $res['webp'] = $prev; }
      // WebP plus lourd que l'original (rare, petits PNG) : inutile de le servir
      if ($res['webp'] >= $res['after']) { @unlink($webp); $res['webp'] = 0; }
    }
  }
  imagedestroy($img);
  $res['ok'] = true;
  return $res;
}

/**
 * Optimise toutes les images d'un dossier (hors .webp déjà générés à côté d'un JPEG/PNG).
 *
 * @return array{files:int,before:int,after:int,skipped:int}
 */
function pvs_optimize_dir(string $dir, int $maxSide): array {
  $tot = ['files' => 0, 'before' => 0, 'after' => 0, 'skipped' => 0];
  foreach (glob(rtrim($dir, '/').'/*.{png,jpg,jpeg,PNG,JPG,JPEG,webp}', GLOB_BRACE) ?: [] as $f) {
    if (str_ends_with(strtolower($f), '.webp')) {
      $base = substr($f, 0, -5);
      if (is_file($base.'.png') || is_file($base.'.jpg') || is_file($base.'.jpeg')) continue;
    }
    $r = pvs_optimize_image($f, $maxSide);
    if (!$r['ok']) { $tot['skipped']++; continue; } // illisible ou non modifiable (droits du fichier)
    $tot['files']++;
    $tot['before'] += $r['before'];
    // Poids réellement servi aux navigateurs modernes : le WebP s'il existe
    $tot['after'] += $r['webp'] > 0 ? $r['webp'] : $r['after'];
  }
  return $tot;
}
