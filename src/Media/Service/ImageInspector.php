<?php

declare(strict_types=1);

namespace App\Media\Service;

use finfo;
use RuntimeException;

/**
 * Contrôle le poids, la signature réelle et les dimensions d'une image téléversée.
 */
final class ImageInspector
{
    public const int MAX_BYTES = 8388608;

    public const int MAX_SIDE = 8000;

    public const int MAX_PIXELS = 36000000;

    /** @var array<int, string> */
    private const array ALLOWED_TYPES = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    /**
     * @return array{mime: string, width: int, height: int, size: int, sha256: string}
     */
    public function inspect(string $filePath): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('Fichier image illisible.');
        }

        $size = filesize($filePath);
        if ($size === false || $size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Taille d\'image invalide (8 Mo maximum).');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($filePath);
        if (!in_array($detectedMime, self::ALLOWED_TYPES, true)) {
            throw new RuntimeException('Format d\'image refusé (JPG, PNG ou WebP uniquement).');
        }

        $info = getimagesize($filePath);
        if (!is_array($info)) {
            throw new RuntimeException('Impossible de lire les dimensions de l\'image.');
        }

        $imageType = (int) ($info[2] ?? 0);
        if (!isset(self::ALLOWED_TYPES[$imageType]) || self::ALLOWED_TYPES[$imageType] !== $detectedMime) {
            throw new RuntimeException('La signature réelle de l\'image ne correspond pas à son type.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        if ($width <= 0 || $height <= 0 || $width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            throw new RuntimeException('Dimensions d\'image invalides (8 000 px par côté maximum).');
        }
        if (($width * $height) > self::MAX_PIXELS) {
            throw new RuntimeException('Définition d\'image excessive (36 millions de pixels maximum).');
        }

        return [
            'mime' => $detectedMime,
            'width' => $width,
            'height' => $height,
            'size' => $size,
            'sha256' => (string) hash_file('sha256', $filePath),
        ];
    }
}
