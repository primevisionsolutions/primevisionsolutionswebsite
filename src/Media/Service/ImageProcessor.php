<?php

declare(strict_types=1);

namespace App\Media\Service;

use App\Media\Contract\MediaStorageInterface;
use GdImage;
use RuntimeException;
use Throwable;

/**
 * Réécrit une image par GD sans métadonnées, la redresse (EXIF) et la limite à 1 920 px en WebP.
 */
final class ImageProcessor
{
    /** @var list<int> */
    public const array VARIANT_WIDTHS = MediaStorageInterface::VARIANT_WIDTHS;

    public const int MAX_OUTPUT_WIDTH = 1920;

    private const int WEBP_QUALITY = 84;

    private const int SAFETY_MARGIN_BYTES = 8388608;

    /**
     * @return array{mainPath: string, width: int, height: int, size: int, variants: array<int, string>}
     */
    public function processToWebp(string $sourcePath, string $mime, string $targetDir, string $baseName): array
    {
        $orientation = $this->readExifOrientation($sourcePath, $mime);
        $this->assertEnoughMemory($sourcePath, $orientation);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Impossible de créer le dossier de destination des médias.');
        }

        $writtenFiles = [];
        try {
            $source = $this->loadImage($sourcePath, $mime);
            $source = $this->applyExifOrientation($source, $orientation);
            $main = $this->resizeToMaxWidth($source, self::MAX_OUTPUT_WIDTH);
            $width = imagesx($main);
            $height = imagesy($main);

            $mainPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $baseName . '.webp';
            $writtenFiles[] = $mainPath;
            $this->saveWebp($main, $mainPath);

            $variants = $this->createVariants($main, $width, $height, $targetDir, $baseName, $writtenFiles);

            return [
                'mainPath' => $mainPath,
                'width' => $width,
                'height' => $height,
                'size' => (int) (filesize($mainPath) ?: 0),
                'variants' => $variants,
            ];
        } catch (Throwable $exception) {
            foreach ($writtenFiles as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            throw $exception;
        }
    }

    /**
     * @param list<string> $writtenFiles
     * @return array<int, string>
     */
    private function createVariants(
        GdImage $main,
        int $width,
        int $height,
        string $targetDir,
        string $baseName,
        array &$writtenFiles,
    ): array {
        $variants = [];
        foreach (self::VARIANT_WIDTHS as $variantWidth) {
            if ($variantWidth >= $width) {
                continue;
            }
            $variantHeight = max(1, (int) round(($height * $variantWidth) / $width));
            $variantPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . sprintf('%s-%d.webp', $baseName, $variantWidth);
            $writtenFiles[] = $variantPath;
            $this->writeResized($main, $width, $height, $variantWidth, $variantHeight, $variantPath);
            $variants[$variantWidth] = $variantPath;
        }

        return $variants;
    }

    private function assertEnoughMemory(string $sourcePath, int $orientation): void
    {
        $limit = $this->memoryLimitBytes();
        if ($limit < 0) {
            return;
        }
        $info = getimagesize($sourcePath);
        if (!is_array($info)) {
            return;
        }

        $bytesPerPixel = in_array($orientation, [3, 5, 6, 7, 8], true) ? 10 : 6;
        $estimated = ((int) $info[0] * (int) $info[1] * $bytesPerPixel)
            + (self::MAX_OUTPUT_WIDTH * self::MAX_OUTPUT_WIDTH * 4)
            + self::SAFETY_MARGIN_BYTES;
        if ($estimated > ($limit - memory_get_usage(true))) {
            throw new RuntimeException('Mémoire PHP insuffisante pour traiter cette image. Réduisez sa définition avant envoi.');
        }
    }

    private function memoryLimitBytes(): int
    {
        $raw = trim((string) ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return -1;
        }

        $unit = strtolower(substr($raw, -1));
        $number = (int) $raw;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function loadImage(string $path, string $mime): GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png' => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
            default => false,
        };

        if (!$image instanceof GdImage) {
            throw new RuntimeException('Impossible de décoder l\'image avec GD.');
        }

        if (!imageistruecolor($image) && !imagepalettetotruecolor($image)) {
            throw new RuntimeException('Impossible de convertir l\'image en couleurs vraies.');
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    private function readExifOrientation(string $path, string $mime): int
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return 1;
        }
        $exif = @exif_read_data($path);

        return is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    }

    private function applyExifOrientation(GdImage $image, int $orientation): GdImage
    {
        return match ($orientation) {
            2 => $this->flip($image, IMG_FLIP_HORIZONTAL),
            3 => $this->rotate($image, 180),
            4 => $this->flip($image, IMG_FLIP_VERTICAL),
            5 => $this->rotate($this->flip($image, IMG_FLIP_VERTICAL), -90),
            6 => $this->rotate($image, -90),
            7 => $this->rotate($this->flip($image, IMG_FLIP_HORIZONTAL), -90),
            8 => $this->rotate($image, 90),
            default => $image,
        };
    }

    private function flip(GdImage $image, int $mode): GdImage
    {
        imageflip($image, $mode);

        return $image;
    }

    private function rotate(GdImage $image, float $angle): GdImage
    {
        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function resizeToMaxWidth(GdImage $source, int $maxWidth): GdImage
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        if ($srcW <= $maxWidth) {
            return $source;
        }

        $dstH = max(1, (int) round(($srcH * $maxWidth) / $srcW));
        $canvas = $this->createTransparentCanvas($maxWidth, $dstH);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $maxWidth, $dstH, $srcW, $srcH);

        return $canvas;
    }

    private function writeResized(
        GdImage $source,
        int $srcW,
        int $srcH,
        int $dstW,
        int $dstH,
        string $targetPath,
    ): void {
        $canvas = $this->createTransparentCanvas($dstW, $dstH);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        $this->saveWebp($canvas, $targetPath);
    }

    private function createTransparentCanvas(int $width, int $height): GdImage
    {
        if ($width < 1 || $height < 1) {
            throw new RuntimeException('Dimensions de destination invalides.');
        }
        $canvas = imagecreatetruecolor($width, $height);
        if (!$canvas instanceof GdImage) {
            throw new RuntimeException('Impossible de créer l\'image redimensionnée.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        }

        return $canvas;
    }

    private function saveWebp(GdImage $image, string $targetPath): void
    {
        if (!imagewebp($image, $targetPath, self::WEBP_QUALITY)) {
            throw new RuntimeException('Échec d\'écriture de l\'image WebP.');
        }
        $size = is_file($targetPath) ? filesize($targetPath) : false;
        if ($size === false || $size <= 0) {
            throw new RuntimeException('Le fichier WebP généré est absent ou vide.');
        }
    }
}
