<?php

declare(strict_types=1);

namespace App\Shared\Legacy;

use RuntimeException;

/**
 * Localise, contrôle et copie les fichiers CV de l'ancien stockage vers var/storage/cv/ sans fuite hors dossier.
 */
final class LegacyCvCopier
{
    private const int MAX_CV_BYTES = 5242880;

    private const string TARGET_NAME_PATTERN = '/\Acv-\d{8}-[0-9a-f]{24}\.(pdf|doc|docx)\z/';

    /** @var list<string> */
    private const array SUBDIR_CANDIDATES = ['', 'data/careers/cv', 'careers/cv', 'cv'];

    public function __construct(
        private readonly string $targetStorageDir,
    ) {
    }

    /**
     * @return 'already_present'|'copied'|'ready'|'missing'
     */
    public function process(?string $sourceRoot, string $legacyCvName, string $targetCvName, bool $execute): string
    {
        if (preg_match(self::TARGET_NAME_PATTERN, $targetCvName) !== 1) {
            return 'missing';
        }

        $destination = rtrim($this->targetStorageDir, '/\\') . DIRECTORY_SEPARATOR . $targetCvName;
        if (is_file($destination)) {
            return 'already_present';
        }

        $sourceFile = $this->locateValidSource($sourceRoot, $legacyCvName);
        if ($sourceFile === null) {
            return 'missing';
        }

        if (!$execute) {
            return 'ready';
        }

        if (!is_dir($this->targetStorageDir) && !mkdir($this->targetStorageDir, 0750, true) && !is_dir($this->targetStorageDir)) {
            throw new RuntimeException('Impossible de créer le dossier de stockage des CV (var/storage/cv).');
        }
        if (!copy($sourceFile, $destination)) {
            throw new RuntimeException('Échec de copie d’un fichier CV vers var/storage/cv.');
        }
        @chmod($destination, 0640);

        return 'copied';
    }

    private function locateValidSource(?string $sourceRoot, string $legacyCvName): ?string
    {
        $cleanName = basename(str_replace('\\', '/', trim($legacyCvName)));
        if ($sourceRoot === null || $sourceRoot === '' || $cleanName === '') {
            return null;
        }

        $realRoot = realpath($sourceRoot);
        if ($realRoot === false || !is_dir($realRoot)) {
            return null;
        }
        $rootPrefix = rtrim($realRoot, '/\\') . DIRECTORY_SEPARATOR;

        foreach (self::SUBDIR_CANDIDATES as $sub) {
            $dir = $sub === '' ? $realRoot : $realRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sub);
            $realFile = realpath($dir . DIRECTORY_SEPARATOR . $cleanName);
            if ($realFile === false || !is_file($realFile) || !is_readable($realFile) || !str_starts_with($realFile, $rootPrefix)) {
                continue;
            }
            if ($this->hasValidSizeAndSignature($realFile)) {
                return $realFile;
            }
        }

        return null;
    }

    private function hasValidSizeAndSignature(string $path): bool
    {
        $size = @filesize($path);
        if (!is_int($size) || $size <= 0 || $size > self::MAX_CV_BYTES) {
            return false;
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $head = (string) fread($handle, 8);
        fclose($handle);

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf' => str_starts_with($head, '%PDF-'),
            'doc' => str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"),
            'docx' => str_starts_with($head, "PK\x03\x04"),
            default => false,
        };
    }
}
