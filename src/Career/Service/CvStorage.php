<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Contract\CvStorageInterface;

/**
 * Accède aux fichiers CV dans var/storage/cv en empêchant toute traversée de répertoire.
 */
final class CvStorage implements CvStorageInterface
{
    private const string NAME_PATTERN = '/\Acv-\d{8}-[0-9a-f]{24}\.(pdf|doc|docx)\z/';

    public function __construct(
        private readonly string $storageDir,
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
        if (!str_starts_with($candidate, $prefix)) {
            return null;
        }

        return $candidate;
    }

    public function delete(string $storedName): bool
    {
        $path = $this->resolvePath($storedName);
        if ($path === null) {
            return true;
        }

        return unlink($path);
    }
}
