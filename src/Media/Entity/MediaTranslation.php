<?php

declare(strict_types=1);

namespace App\Media\Entity;

/**
 * Représente le texte alternatif traduit d'une image.
 */
final readonly class MediaTranslation
{
    public function __construct(
        public int $mediaId,
        public string $locale,
        public string $alt,
    ) {
    }
}
