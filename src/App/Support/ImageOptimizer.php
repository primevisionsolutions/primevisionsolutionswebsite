<?php

declare(strict_types=1);

namespace App\Support;

use Imagick;
use Throwable;

require_once \dirname(__DIR__, 2).'/Support/images.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Support/images.php (les fonctions historiques restent disponibles comme façades).
 */
final class ImageOptimizer
{
    /**
     * Détecte le moteur serveur capable de produire du WebP ('gd', 'imagick' ou '' si indisponible).
     */
    public static function webpEngine(): string
    {
        if (extension_loaded('gd') && function_exists('imagewebp')) {
            $gd = function_exists('gd_info') ? gd_info() : [];
            if (!array_key_exists('WebP Support', $gd) || !empty($gd['WebP Support'])) {
                return 'gd';
            }
        }
        if (class_exists('Imagick')) {
            try {
                $formats = array_map('strtoupper', Imagick::queryFormats('WEBP'));
                if (in_array('WEBP', $formats, true)) {
                    return 'imagick';
                }
            } catch (Throwable $ignore) {
            }
        }
        return '';
    }

    /**
     * Calcule le chemin de la variante JPEG 1200x630 de partage social (-og.jpg) associée à une image source.
     */
    public static function ogJpgPath(string $srcPath): string
    {
        if (preg_match('/-og\.jpe?g$/i', $srcPath)) {
            return '';
        }
        $og = (string) preg_replace('/\.(?:png|jpe?g|webp)$/i', '-og.jpg', $srcPath);
        return $og !== $srcPath ? $og : '';
    }

    /**
     * Génère une image JPEG 1200x630 px (qualité ~82, descente par paliers jusqu'à 70 si > 200 Ko)
     * destinée aux balises og:image et twitter:image, sans modifier le fichier source.
     *
     * @return array{ok:bool,path:string,bytes:int,up_to_date:bool}
     */
    public static function generateOgJpeg(string $srcPath, ?string $destPath = null, bool $force = false): array
    {
        $dest = $destPath ?? self::ogJpgPath($srcPath);
        $out = ['ok' => false, 'path' => '', 'bytes' => 0, 'up_to_date' => false];
        if ($dest === '' || !is_file($srcPath) || !is_writable(dirname($dest))) {
            return $out;
        }

        clearstatcache(true, $srcPath);
        clearstatcache(true, $dest);
        if (!$force && is_file($dest) && (int) @filesize($dest) > 0 && (int) @filemtime($dest) >= (int) @filemtime($srcPath)) {
            return [
                'ok'         => true,
                'path'       => $dest,
                'bytes'      => (int) @filesize($dest),
                'up_to_date' => true,
            ];
        }

        $qualities = [IMG_OG_QUALITY, 78, 74, 70];
        $tmp = $dest.'.'.bin2hex(random_bytes(3)).'.tmp';

        // Priorité à GD (présent en standard sur IONOS et Laragon)
        if (extension_loaded('gd') && function_exists('imagejpeg')) {
            $info = @getimagesize($srcPath);
            if (is_array($info) && !empty($info[0]) && !empty($info[1])) {
                [$w, $h, $type] = [(int) $info[0], (int) $info[1], (int) $info[2]];
                if ($w <= 8000 && $h <= 8000) {
                    $src = match ($type) {
                        IMAGETYPE_JPEG => @imagecreatefromjpeg($srcPath),
                        IMAGETYPE_PNG  => @imagecreatefrompng($srcPath),
                        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
                        default        => false,
                    };
                    if ($src) {
                        $canvas = imagecreatetruecolor(IMG_OG_WIDTH, IMG_OG_HEIGHT);
                        // Fond bleu nuit de la charte au cas où l'image source comporte de la transparence
                        $bg = imagecolorallocate($canvas, 5, 11, 30);
                        imagefill($canvas, 0, 0, $bg);
                        imagealphablending($canvas, true);

                        // Recadrage centré « cover » vers 1200x630 sans déformation d'aspect
                        $srcRatio = $w / $h;
                        $dstRatio = IMG_OG_WIDTH / IMG_OG_HEIGHT;
                        if ($srcRatio > $dstRatio) {
                            $cropH = $h;
                            $cropW = max(1, (int) round($h * $dstRatio));
                            $srcX  = (int) floor(($w - $cropW) / 2);
                            $srcY  = 0;
                        } else {
                            $cropW = $w;
                            $cropH = max(1, (int) round($w / $dstRatio));
                            $srcX  = 0;
                            $srcY  = (int) floor(($h - $cropH) / 2);
                        }

                        imagecopyresampled($canvas, $src, 0, 0, $srcX, $srcY, IMG_OG_WIDTH, IMG_OG_HEIGHT, $cropW, $cropH);
                        unset($src);
                        if (function_exists('imageinterlace')) {
                            @imageinterlace($canvas, true);
                        }

                        $best = 0;
                        foreach ($qualities as $q) {
                            if (@imagejpeg($canvas, $tmp, $q)) {
                                clearstatcache(true, $tmp);
                                $sz = (int) @filesize($tmp);
                                if ($sz > 0) {
                                    $best = $sz;
                                    if ($sz <= IMG_OG_TARGET_BYTES) {
                                        break;
                                    }
                                }
                            }
                        }
                        unset($canvas);

                        if ($best > 0 && @rename($tmp, $dest)) {
                            clearstatcache(true, $dest);
                            return ['ok' => true, 'path' => $dest, 'bytes' => (int) @filesize($dest), 'up_to_date' => false];
                        }
                        @unlink($tmp);
                    }
                }
            }
        }

        // Repli Imagick si GD n'est pas disponible
        if (class_exists('Imagick')) {
            try {
                $im = new Imagick($srcPath);
                $im->setImageBackgroundColor('#050B1E');
                if (method_exists($im, 'mergeImageLayers')) {
                    $im = $im->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
                }
                $im->cropThumbnailImage(IMG_OG_WIDTH, IMG_OG_HEIGHT);
                $im->setImageFormat('jpeg');
                $best = 0;
                foreach ($qualities as $q) {
                    $im->setImageCompressionQuality($q);
                    if ($im->writeImage($tmp)) {
                        clearstatcache(true, $tmp);
                        $sz = (int) @filesize($tmp);
                        if ($sz > 0) {
                            $best = $sz;
                            if ($sz <= IMG_OG_TARGET_BYTES) {
                                break;
                            }
                        }
                    }
                }
                $im->clear();
                $im->destroy();
                if ($best > 0 && @rename($tmp, $dest)) {
                    clearstatcache(true, $dest);
                    return ['ok' => true, 'path' => $dest, 'bytes' => (int) @filesize($dest), 'up_to_date' => false];
                }
            } catch (Throwable $ignore) {
            }
            @unlink($tmp);
        }

        return $out;
    }

    /**
     * Génère une version .webp redimensionnée (largeur <= $maxWidth, qualité ~80 -> 70 min si > 150 Ko)
     * à côté de l'image source tout en CONSERVANT le fichier PNG/JPG d'origine intact.
     *
     * @return array{ok:bool,up_to_date:bool,before:int,after:int,webp:int,webp_path:string,og_bytes:int,og_path:string,width:int,height:int,resized:bool}
     */
    public static function optimize(string $path, int $maxWidth, bool $preserveOriginal = true, bool $force = true, bool $withOg = false): array
    {
        $res = [
            'ok'         => false,
            'up_to_date' => false,
            'before'     => (int) @filesize($path),
            'after'      => (int) @filesize($path),
            'webp'       => 0,
            'webp_path'  => '',
            'og_bytes'   => 0,
            'og_path'    => '',
            'width'      => 0,
            'height'     => 0,
            'resized'    => false,
        ];
        if (!is_file($path) || !is_writable(dirname($path))) {
            return $res;
        }
        $info = @getimagesize($path);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return $res;
        }
        [$w, $h, $type] = [(int) $info[0], (int) $info[1], (int) $info[2]];
        if ($w > 8000 || $h > 8000) {
            return $res;
        }

        $webp = $type === IMAGETYPE_WEBP
          ? $path
          : (string) preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $path);
        $ogTarget = $withOg ? self::ogJpgPath($path) : '';

        clearstatcache(true, $path);
        if ($webp !== '') {
            clearstatcache(true, $webp);
        }
        if ($ogTarget !== '') {
            clearstatcache(true, $ogTarget);
        }

        $srcMtime = (int) @filemtime($path);
        $webpUpToDate = ($webp !== '' && $webp !== $path && is_file($webp) && (int) @filesize($webp) > 0 && (int) @filemtime($webp) >= $srcMtime);
        $ogUpToDate   = (!$withOg || $ogTarget === '' || (is_file($ogTarget) && (int) @filesize($ogTarget) > 0 && (int) @filemtime($ogTarget) >= $srcMtime));

        if (!$force && $webpUpToDate && $ogUpToDate) {
            $wInfo = @getimagesize($webp);
            $res['ok']         = true;
            $res['up_to_date'] = true;
            $res['webp']       = (int) @filesize($webp);
            $res['webp_path']  = $webp;
            $res['width']      = is_array($wInfo) && !empty($wInfo[0]) ? (int) $wInfo[0] : min($w, $maxWidth);
            $res['height']     = is_array($wInfo) && !empty($wInfo[1]) ? (int) $wInfo[1] : (int) round($h * min(1.0, $maxWidth / $w));
            if ($withOg && $ogTarget !== '' && is_file($ogTarget)) {
                $res['og_bytes'] = (int) @filesize($ogTarget);
                $res['og_path']  = $ogTarget;
            }
            return $res;
        }

        $engine = self::webpEngine();
        $qualities = $maxWidth >= IMG_MAX_REALISATION ? [IMG_WEBP_QUALITY, 77, 74, IMG_WEBP_MIN_QUALITY] : [IMG_WEBP_QUALITY];
        $scale = min(1.0, $maxWidth / $w);
        $nw = $scale < 1.0 ? max(1, (int) round($w * $scale)) : $w;
        $nh = $scale < 1.0 ? max(1, (int) round($h * $scale)) : $h;
        $res['width']   = $nw;
        $res['height']  = $nh;
        $res['resized'] = ($scale < 1.0);

        if ($engine === 'gd' && extension_loaded('gd')) {
            $src = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG  => @imagecreatefrompng($path),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
                default        => false,
            };
            if (!$src) {
                return $res;
            }

            $alpha = $type !== IMAGETYPE_JPEG;
            $img = $src;
            if ($scale < 1.0) {
                $img = imagecreatetruecolor($nw, $nh);
                if ($alpha) {
                    imagealphablending($img, false);
                    imagesavealpha($img, true);
                    imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
                }
                imagecopyresampled($img, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                unset($src);
            } elseif ($alpha) {
                imagealphablending($img, false);
                imagesavealpha($img, true);
            }

            // GD refuse d'encoder en WebP une image en palette (PNG 8 bits, type couleur 3) :
            // « Palette image not supported by webp ». Sans redimensionnement (largeur <= max),
            // l'image restait en palette et aucun WebP n'était produit. Conversion en couleurs réelles.
            if (!imageistruecolor($img)) {
                imagepalettetotruecolor($img);
                if ($alpha) {
                    imagealphablending($img, false);
                    imagesavealpha($img, true);
                }
            }

            if (!$preserveOriginal && $res['resized'] && $type !== IMAGETYPE_WEBP && is_writable($path)) {
                $tmp = $path.'.tmp';
                $written = match ($type) {
                    IMAGETYPE_JPEG => imagejpeg($img, $tmp, IMG_JPEG_QUALITY),
                    IMAGETYPE_PNG  => imagepng($img, $tmp, 9),
                    default        => false,
                };
                clearstatcache(true, $tmp);
                if ($written && filesize($tmp) > 0 && filesize($tmp) < $res['before']) {
                    rename($tmp, $path);
                } else {
                    @unlink($tmp);
                }
            }
            clearstatcache(true, $path);
            $res['after'] = (int) @filesize($path);

            if ($webp !== '' && ($force || !$webpUpToDate)) {
                $tmpWebp = $webp.'.'.bin2hex(random_bytes(3)).'.tmp';
                $bestSize = 0;
                foreach ($qualities as $q) {
                    if (@imagewebp($img, $tmpWebp, $q)) {
                        clearstatcache(true, $tmpWebp);
                        $sz = (int) @filesize($tmpWebp);
                        if ($sz > 0) {
                            $bestSize = $sz;
                            if ($sz <= IMG_WEBP_TARGET_BYTES) {
                                break;
                            }
                        }
                    }
                }
                if ($bestSize > 0 && @rename($tmpWebp, $webp)) {
                    clearstatcache(true, $webp);
                    $res['webp']      = (int) @filesize($webp);
                    $res['webp_path'] = $webp;
                    if ($type === IMAGETYPE_WEBP) {
                        $res['after'] = $res['webp'];
                    }
                } else {
                    @unlink($tmpWebp);
                }
            } elseif ($webpUpToDate) {
                $res['webp']      = (int) @filesize($webp);
                $res['webp_path'] = $webp;
            }

            unset($img);
            $res['ok'] = ($res['webp'] > 0);
        } elseif ($engine === 'imagick' && class_exists('Imagick')) {
            try {
                $im = new Imagick($path);
                if ($scale < 1.0) {
                    $im->resizeImage($nw, $nh, Imagick::FILTER_LANCZOS, 1);
                }
                $im->setImageFormat('webp');
                if ($webp !== '' && ($force || !$webpUpToDate)) {
                    $tmpWebp = $webp.'.'.bin2hex(random_bytes(3)).'.tmp';
                    $bestSize = 0;
                    foreach ($qualities as $q) {
                        $im->setImageCompressionQuality($q);
                        if ($im->writeImage($tmpWebp)) {
                            clearstatcache(true, $tmpWebp);
                            $sz = (int) @filesize($tmpWebp);
                            if ($sz > 0) {
                                $bestSize = $sz;
                                if ($sz <= IMG_WEBP_TARGET_BYTES) {
                                    break;
                                }
                            }
                        }
                    }
                    if ($bestSize > 0 && @rename($tmpWebp, $webp)) {
                        clearstatcache(true, $webp);
                        $res['webp']      = (int) @filesize($webp);
                        $res['webp_path'] = $webp;
                    } else {
                        @unlink($tmpWebp);
                    }
                } elseif ($webpUpToDate) {
                    $res['webp']      = (int) @filesize($webp);
                    $res['webp_path'] = $webp;
                }
                $im->clear();
                $im->destroy();
                $res['ok'] = ($res['webp'] > 0);
            } catch (Throwable $ignore) {
                return $res;
            }
        } else {
            return $res;
        }

        if ($withOg && $ogTarget !== '') {
            $ogRes = self::generateOgJpeg($path, $ogTarget, $force);
            if ($ogRes['ok']) {
                $res['og_bytes'] = $ogRes['bytes'];
                $res['og_path']  = $ogRes['path'];
            }
        }

        return $res;
    }

    /**
     * Génère/met à jour les versions WebP (et -og.jpg si $withOg) de toutes les images d'un dossier
     * sans supprimer les PNG/JPG originaux et sans reconvertir les WebP déjà plus récents que leur source.
     *
     * @return array{files:int,converted:int,up_to_date:int,before:int,after:int,skipped:int,details:list<array<string,mixed>>}
     */
    public static function optimizeDirectory(string $dir, int $maxWidth, bool $preserveOriginal = true, bool $force = false, bool $withOg = false): array
    {
        $tot = [
            'files'      => 0,
            'converted'  => 0,
            'up_to_date' => 0,
            'before'     => 0,
            'after'      => 0,
            'skipped'    => 0,
            'details'    => [],
        ];
        $dirClean = rtrim($dir, '/\\');
        if (!is_dir($dirClean)) {
            return $tot;
        }
        $entries = @scandir($dirClean) ?: [];
        sort($entries);
        $files = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (preg_match('/-og\.jpe?g$/i', $entry)) {
                continue;
            }
            if (preg_match('/\.(?:png|jpe?g|webp)$/i', $entry)) {
                $full = $dirClean.'/'.$entry;
                if (is_file($full)) {
                    $files[] = $full;
                }
            }
        }
        foreach ($files as $f) {
            if (str_ends_with(strtolower($f), '.webp')) {
                $base = substr($f, 0, -5);
                if (is_file($base.'.png') || is_file($base.'.jpg') || is_file($base.'.jpeg') || is_file($base.'.PNG') || is_file($base.'.JPG') || is_file($base.'.JPEG')) {
                    continue;
                }
            }
            $r = self::optimize($f, $maxWidth, $preserveOriginal, $force, $withOg);
            if (!$r['ok']) {
                $tot['skipped']++;
                continue;
            }
            $tot['files']++;
            if ($r['up_to_date']) {
                $tot['up_to_date']++;
            } else {
                $tot['converted']++;
            }
            $tot['before'] += $r['before'];
            $served = $r['webp'] > 0 ? $r['webp'] : $r['after'];
            $tot['after'] += $served;
            $tot['details'][] = [
                'file'       => basename($f),
                'up_to_date' => $r['up_to_date'],
                'before'     => $r['before'],
                'webp'       => $r['webp'],
                'og_bytes'   => $r['og_bytes'],
                'width'      => $r['width'],
                'height'     => $r['height'],
            ];
        }
        return $tot;
    }
}
