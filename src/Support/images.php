<?php
declare(strict_types=1);

// Optimisation des images téléversées (logos clients, réalisations) avec GD :
// redimensionnement à une taille d'affichage raisonnable + création d'une copie WebP voisine
// (servie automatiquement via <picture> par les gabarits du site).

const IMG_MAX_LOGO          = 480;         // logos clients : affichés à ~160 px de large (x3 écrans Retina)
const IMG_MAX_REALISATION   = 1600;        // visuels de réalisations : largeur maximale 1600 px
const IMG_WEBP_QUALITY      = 80;
const IMG_JPEG_QUALITY      = 82;
const IMG_WEBP_TARGET_BYTES = 150 * 1024;  // objectif < 150 Ko par fichier WebP

/**
 * Génère une version .webp redimensionnée (largeur <= $maxWidth, qualité ~80, objectif < 150 Ko)
 * à côté de l'image source tout en CONSERVANT le fichier PNG/JPG d'origine intact.
 * Si le fichier téléversé est déjà un .webp dépassant $maxWidth, il est redimensionné sur place.
 *
 * @return array{ok:bool,before:int,after:int,webp:int,webp_path:string,width:int,height:int,resized:bool}
 */
function pvs_optimize_image(string $path, int $maxWidth, bool $preserveOriginal = true): array {
  $res = [
    'ok'        => false,
    'before'    => (int)@filesize($path),
    'after'     => (int)@filesize($path),
    'webp'      => 0,
    'webp_path' => '',
    'width'     => 0,
    'height'    => 0,
    'resized'   => false,
  ];
  if (!extension_loaded('gd') || !is_file($path) || !is_writable(dirname($path))) return $res;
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
  $scale = min(1.0, $maxWidth / $w);
  $nw = $w;
  $nh = $h;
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
  $res['width']  = $nw;
  $res['height'] = $nh;

  // On conserve toujours les PNG/JPG d'origine intacts lorsque $preserveOriginal === true.
  if (!$preserveOriginal && $res['resized'] && $type !== IMAGETYPE_WEBP && is_writable($path)) {
    $tmp = $path.'.tmp';
    $written = match ($type) {
      IMAGETYPE_JPEG => imagejpeg($img, $tmp, IMG_JPEG_QUALITY),
      IMAGETYPE_PNG  => imagepng($img, $tmp, 9),
      default        => false,
    };
    clearstatcache(true, $tmp);
    if ($written && filesize($tmp) > 0 && filesize($tmp) < $res['before']) rename($tmp, $path);
    else @unlink($tmp);
  }
  clearstatcache(true, $path);
  $res['after'] = (int)@filesize($path);

  // Écriture / mise à jour du fichier WebP (qualité ~80, descente progressive si > 150 Ko)
  if (function_exists('imagewebp')) {
    $webp = $type === IMAGETYPE_WEBP
      ? $path
      : (string)preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $path);
    if ($webp !== '') {
      $qualities = $maxWidth >= IMG_MAX_REALISATION ? [IMG_WEBP_QUALITY, 74, 68, 62, 56] : [IMG_WEBP_QUALITY];
      $tmpWebp = $webp.'.tmp';
      $bestSize = 0;
      foreach ($qualities as $q) {
        if (@imagewebp($img, $tmpWebp, $q)) {
          clearstatcache(true, $tmpWebp);
          $sz = (int)@filesize($tmpWebp);
          if ($sz > 0) {
            $bestSize = $sz;
            if ($sz <= IMG_WEBP_TARGET_BYTES) break;
          }
        }
      }
      if ($bestSize > 0) {
        rename($tmpWebp, $webp);
        clearstatcache(true, $webp);
        $res['webp']      = (int)@filesize($webp);
        $res['webp_path'] = $webp;
        if ($type === IMAGETYPE_WEBP) $res['after'] = $res['webp'];
      } else {
        @unlink($tmpWebp);
      }
    }
  }

  imagedestroy($img);
  $res['ok'] = true;
  return $res;
}

/**
 * Génère/met à jour les versions WebP de toutes les images d'un dossier sans supprimer les PNG/JPG originaux.
 *
 * @return array{files:int,before:int,after:int,skipped:int,details:list<array<string,mixed>>}
 */
function pvs_optimize_dir(string $dir, int $maxWidth, bool $preserveOriginal = true): array {
  $tot = ['files' => 0, 'before' => 0, 'after' => 0, 'skipped' => 0, 'details' => []];
  $dirClean = rtrim($dir, '/\\');
  if (!is_dir($dirClean)) return $tot;
  $entries = @scandir($dirClean) ?: [];
  sort($entries);
  $files = [];
  foreach ($entries as $entry) {
    if ($entry === '.' || $entry === '..') continue;
    if (preg_match('/\.(?:png|jpe?g|webp)$/i', $entry)) {
      $full = $dirClean.'/'.$entry;
      if (is_file($full)) $files[] = $full;
    }
  }
  foreach ($files as $f) {
    if (str_ends_with(strtolower($f), '.webp')) {
      $base = substr($f, 0, -5);
      if (is_file($base.'.png') || is_file($base.'.jpg') || is_file($base.'.jpeg') || is_file($base.'.PNG') || is_file($base.'.JPG') || is_file($base.'.JPEG')) {
        continue;
      }
    }
    $r = pvs_optimize_image($f, $maxWidth, $preserveOriginal);
    if (!$r['ok']) { $tot['skipped']++; continue; }
    $tot['files']++;
    $tot['before'] += $r['before'];
    $served = $r['webp'] > 0 ? $r['webp'] : $r['after'];
    $tot['after'] += $served;
    $tot['details'][] = [
      'file'   => basename($f),
      'before' => $r['before'],
      'webp'   => $r['webp'],
      'width'  => $r['width'],
      'height' => $r['height'],
    ];
  }
  return $tot;
}
