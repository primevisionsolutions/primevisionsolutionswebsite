<?php

declare(strict_types=1);

namespace App\Media\Service;

use GdImage;
use RuntimeException;

/**
 * Réécrit une image par GD sans métadonnées et génère des variantes WebP redimensionnées.
 */
final class ImageProcessor
{
    /** @var list<int> */
    public const array VARIANT_WIDTHS = [480, 960, 1440, 1920];

    private const int WEBP_QUALITY = 84;

    /**
     * @return array{mainPath: string, width: int, height: int, size: int, variants: array<int, string>}
     */
    public function processToWebp(string $sourcePath, string $mime, string $targetDir, string $baseName): array
    {
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0750, true);
        }

        $source = $this->loadImage($sourcePath, $mime);
        $width = imagesx($source);
        $height = imagesy($source);

        $mainPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $baseName . '.webp';
        $this->saveWebp($source, $mainPath);

        $variants = [];
        foreach (self::VARIANT_WIDTHS as $variantWidth) {
            if ($variantWidth >= $width) {
                continue;
            }
            $variantHeight = max(1, (int) round(($height * $variantWidth) / $width));
            $variantPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . sprintf('%s-%d.webp', $baseName, $variantWidth);
            $this->writeResized($source, $width, $height, $variantWidth, $variantHeight, $variantPath);
            $variants[$variantWidth] = $variantPath;
        }

        return [
            'mainPath' => $mainPath,
            'width' => $width,
            'height' => $height,
            'size' => (int) (filesize($mainPath) ?: 0),
            'variants' => $variants,
        ];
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

        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    private function writeResized(
        GdImage $source,
        int $srcW,
        int $srcH,
        int $dstW,
        int $dstH,
        string $targetPath,
    ): void {
        $canvas = imagecreatetruecolor($dstW, $dstH);
        if (!$canvas instanceof GdImage) {
            throw new RuntimeException('Impossible de créer l\'image redimensionnée.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $transparent);
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        $this->saveWebp($canvas, $targetPath);
    }

    private function saveWebp(GdImage $image, string $targetPath): void
    {
        if (!imagewebp($image, $targetPath, self::WEBP_QUALITY)) {
            throw new RuntimeException('Échec d\'écriture de l\'image WebP.');
        }
    }
}
