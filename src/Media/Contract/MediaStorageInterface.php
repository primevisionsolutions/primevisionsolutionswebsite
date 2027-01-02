<?php

declare(strict_types=1);

namespace App\Media\Contract;

use App\Core\Http\UploadedFile;
use App\Media\Entity\Media;

/**
 * Contrat d'enregistrement et de suppression d'images dans le stockage public/media/.
 */
interface MediaStorageInterface
{
    /** @var list<int> */
    public const array VARIANT_WIDTHS = [480, 800, 960, 1440, 1920];

    public function store(UploadedFile $file, string $locale = 'fr', string $alt = ''): Media;

    /**
     * Importe un fichier local déjà présent sur le disque (réservé aux commandes CLI).
     */
    public function importFile(string $path, string $locale = 'fr', string $alt = ''): Media;

    public function find(int $mediaId): ?Media;

    public function findAlt(int $mediaId, string $locale): ?string;

    public function saveAlt(int $mediaId, string $locale, string $alt): void;

    public function delete(int $mediaId): void;

    public function srcset(string $relativePath, int $originalWidth): string;
}
