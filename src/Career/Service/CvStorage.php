<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Contract\CvStorageInterface;
use App\Core\Log\Logger;

/**
 * Accède aux fichiers CV dans var/storage/cv en empêchant toute traversée de répertoire.
 */
final class CvStorage implements CvStorageInterface
{
    private const string NAME_PATTERN = '/\Acv-\d{8}-[0-9a-f]{24}\.(pdf|doc|docx)\z/';

    public function __construct(
        private readonly string $storageDir,
        private readonly Logger $logger,
    ) {
    }

    public function resolvePath(string $storedName): ?string
    {
        if (preg_match(self::NAME_PATTERN, $storedName) !== 1) {
            return null;
        }

        $baseDir = realpath($this->storageDir);
        if ($baseDir === false) {
            return null;
        }

        $candidate = realpath($baseDir . DIRECTORY_SEPARATOR . $storedName);
        if ($candidate === false || !is_file($candidate)) {
            return null;
        }

        $prefix = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;

        return str_starts_with($candidate, $prefix) ? $candidate : null;
    }

    public function delete(string $storedName): bool
    {
        $state = $this->resolveDeletableTarget($storedName);
        if ($state === null) {
            return false;
        }
        if ($state === '') {
            return true;
        }

        return $this->unlinkSafely($state);
    }

    /**
     * Retourne le chemin absolu à supprimer, '' si déjà absent, ou null en cas d'erreur de sécurité/accès.
     */
    private function resolveDeletableTarget(string $storedName): ?string
    {
        if (preg_match(self::NAME_PATTERN, $storedName) !== 1) {
            $this->logger->error('Suppression de CV refusée : format de nom invalide.');

            return null;
        }

        $baseDir = realpath($this->storageDir);
        if ($baseDir === false || !is_dir($baseDir) || !is_writable($baseDir)) {
            $this->logger->error('Suppression de CV refusée : dossier de stockage inaccessible.');

            return null;
        }

        $target = $baseDir . DIRECTORY_SEPARATOR . $storedName;
        if (!file_exists($target)) {
            return '';
        }

        $realTarget = realpath($target);
        $prefix = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;
        if ($realTarget === false || !is_file($realTarget) || !str_starts_with($realTarget, $prefix)) {
            $this->logger->error('Suppression de CV refusée : chemin invalide.');

            return null;
        }

        return $realTarget;
    }

    private function unlinkSafely(string $path): bool
    {
        set_error_handler(static fn (): bool => true);
        try {
            $deleted = unlink($path);
        } finally {
            restore_error_handler();
        }

        if (!$deleted || file_exists($path)) {
            $this->logger->error('Échec de suppression physique d’un fichier CV.');

            return false;
        }

        return true;
    }
}
