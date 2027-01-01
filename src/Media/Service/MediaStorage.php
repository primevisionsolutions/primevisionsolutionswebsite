<?php

declare(strict_types=1);

namespace App\Media\Service;

use App\Core\Http\UploadedFile;
use App\Media\Contract\MediaStorageInterface;
use App\Media\Entity\Media;
use App\Media\Repository\MediaRepository;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Enregistre les images inspectées et converties en WebP dans public/media/AAAA/MM/.
 */
final class MediaStorage implements MediaStorageInterface
{
    public function __construct(
        private readonly string $mediaRoot,
        private readonly ImageInspector $inspector,
        private readonly ImageProcessor $processor,
        private readonly MediaRepository $repository,
    ) {
    }

    public function store(UploadedFile $file, string $locale = 'fr', string $alt = ''): Media
    {
        if (!$file->isValid()) {
            throw new RuntimeException('Téléversement de l\'image invalide.');
        }

        return $this->storeLocalPath($file->tmpPath, $locale, $alt);
    }

    /**
     * Importe une image locale hors téléversement HTTP (réservé aux commandes CLI).
     */
    public function importFile(string $path, string $locale = 'fr', string $alt = ''): Media
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(sprintf('Fichier image introuvable ou illisible : %s', $path));
        }

        return $this->storeLocalPath($path, $locale, $alt);
    }

    private function storeLocalPath(string $sourcePath, string $locale, string $alt): Media
    {
        $info = $this->inspector->inspect($sourcePath);
        $subDir = (new DateTimeImmutable('now'))->format('Y/m');
        $baseName = bin2hex(random_bytes(16));
        $targetDir = rtrim($this->mediaRoot, '/\\') . '/' . $subDir;
        $processed = $this->processor->processToWebp($sourcePath, $info['mime'], $targetDir, $baseName);
        $relativePath = $subDir . '/' . $baseName . '.webp';

        try {
            $mediaId = $this->repository->insert(
                path: $relativePath,
                mime: 'image/webp',
                width: $processed['width'],
                height: $processed['height'],
                size: $processed['size'],
                sha256: (string) hash_file('sha256', $processed['mainPath']),
                createdBy: null,
            );
            if (trim($alt) !== '') {
                $this->repository->upsertTranslation($mediaId, $locale, trim($alt));
            }
            $media = $this->repository->findById($mediaId);
            if ($media === null) {
                throw new RuntimeException('Image enregistrée introuvable.');
            }

            return $media;
        } catch (Throwable $exception) {
            $this->removeFiles($relativePath);
            throw $exception;
        }
    }

    public function find(int $mediaId): ?Media
    {
        return $this->repository->findById($mediaId);
    }

    public function findAlt(int $mediaId, string $locale): ?string
    {
        return $this->repository->findAlt($mediaId, $locale);
    }

    public function saveAlt(int $mediaId, string $locale, string $alt): void
    {
        $normalizedLocale = strtolower(trim($locale));
        $trimmedAlt = trim($alt);
        if ($trimmedAlt === '' && $normalizedLocale !== 'fr') {
            $this->repository->deleteTranslation($mediaId, $normalizedLocale);

            return;
        }

        $this->repository->upsertTranslation($mediaId, $normalizedLocale, $trimmedAlt);
    }

    public function delete(int $mediaId): void
    {
        $media = $this->repository->findById($mediaId);
        if ($media === null) {
            return;
        }

        $this->removeFiles($media->path);
        $this->repository->delete($mediaId);
    }

    public function srcset(string $relativePath, int $originalWidth): string
    {
        $clean = ltrim($relativePath, '/');
        $extension = pathinfo($clean, PATHINFO_EXTENSION);
        $stem = substr($clean, 0, -(strlen($extension) + 1));
        $entries = [];

        foreach (ImageProcessor::VARIANT_WIDTHS as $width) {
            if ($width >= $originalWidth) {
                continue;
            }
            $variantRel = sprintf('%s-%d.%s', $stem, $width, $extension);
            $variantAbs = rtrim($this->mediaRoot, '/\\') . '/' . $variantRel;
            if (is_file($variantAbs)) {
                $entries[] = sprintf('/media/%s %dw', $variantRel, $width);
            }
        }

        $entries[] = sprintf('/media/%s %dw', $clean, $originalWidth);

        return implode(', ', $entries);
    }

    private function removeFiles(string $relativePath): void
    {
        $clean = ltrim($relativePath, '/');
        $mainAbs = rtrim($this->mediaRoot, '/\\') . '/' . $clean;
        if (is_file($mainAbs)) {
            unlink($mainAbs);
        }

        $extension = pathinfo($clean, PATHINFO_EXTENSION);
        $stem = substr($clean, 0, -(strlen($extension) + 1));
        foreach (ImageProcessor::VARIANT_WIDTHS as $width) {
            $variantAbs = rtrim($this->mediaRoot, '/\\') . '/' . sprintf('%s-%d.%s', $stem, $width, $extension);
            if (is_file($variantAbs)) {
                unlink($variantAbs);
            }
        }
    }
}
