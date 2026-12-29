<?php

declare(strict_types=1);

namespace App\Media\Entity;

/**
 * Représente une image téléversée et stockée dans public/media/.
 */
final readonly class Media
{
    public function __construct(
        public int $id,
        public string $path,
        public string $mime,
        public int $width,
        public int $height,
        public int $size,
        public string $sha256,
        public ?int $createdBy,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
