<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Core\Http\UploadedFile;
use ZipArchive;

/**
 * Contrôle l'extension, le type MIME réel, la taille et la signature binaire d'un CV téléversé.
 */
final class CvInspector
{
    public const int MAX_BYTES = 5_242_880;
    private const int MAX_NAME_LENGTH = 255;

    /** @var array<string, string> */
    private const array CANONICAL_MIMES = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    /** @var array<string, list<string>> */
    private const array ALLOWED_MIMES = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/octet-stream', 'application/vnd.ms-office', 'application/x-ole-storage'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
    ];

    /**
     * @return array{ok: true, originalName: string, extension: string, mime: string, size: int, tmpPath: string}|array{ok: false, errorKey: string}
     */
    public function inspect(?UploadedFile $file): array
    {
        if ($file === null || $file->error === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'errorKey' => 'cv_absent'];
        }
        if ($file->error === UPLOAD_ERR_INI_SIZE || $file->error === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'errorKey' => 'cv_taille'];
        }
        if (!$file->isValid()) {
            return ['ok' => false, 'errorKey' => 'cv_recu'];
        }

        $size = filesize($file->tmpPath);
        if (!is_int($size) || $size <= 0) {
            return ['ok' => false, 'errorKey' => 'cv_recu'];
        }
        if ($size > self::MAX_BYTES) {
            return ['ok' => false, 'errorKey' => 'cv_taille'];
        }

        $extension = $file->extension();
        if (!array_key_exists($extension, self::ALLOWED_MIMES)) {
            return ['ok' => false, 'errorKey' => 'cv_format'];
        }

        $mime = $this->detectMime($file->tmpPath);
        if (!in_array($mime, self::ALLOWED_MIMES[$extension], true) || !$this->hasValidSignature($file->tmpPath, $extension)) {
            return ['ok' => false, 'errorKey' => 'cv_format'];
        }

        return [
            'ok' => true,
            'originalName' => $this->sanitizeOriginalName($file->originalName, $extension),
            'extension' => $extension,
            'mime' => self::CANONICAL_MIMES[$extension],
            'size' => $size,
            'tmpPath' => $file->tmpPath,
        ];
    }

    private function detectMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return '';
        }
        $mime = finfo_file($finfo, $path);

        return is_string($mime) ? strtolower($mime) : '';
    }

    private function hasValidSignature(string $path, string $extension): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $header = fread($handle, 8);
        fclose($handle);
        if (!is_string($header)) {
            return false;
        }

        return match ($extension) {
            'pdf' => str_starts_with($header, '%PDF-'),
            'doc' => str_starts_with($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"),
            'docx' => str_starts_with($header, "PK\x03\x04") && $this->isValidDocxArchive($path),
            default => false,
        };
    }

    private function isValidDocxArchive(string $path): bool
    {
        if (!class_exists(ZipArchive::class)) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return false;
        }
        $valid = $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('word/document.xml') !== false;
        $zip->close();

        return $valid;
    }

    private function sanitizeOriginalName(string $rawName, string $extension): string
    {
        $base = basename(str_replace('\\', '/', $rawName));
        $cleaned = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', $base));
        if ($cleaned === '' || $cleaned === '.' || $cleaned === '..') {
            return 'cv.' . $extension;
        }

        if (mb_strlen($cleaned, 'UTF-8') <= self::MAX_NAME_LENGTH) {
            return $cleaned;
        }

        $suffix = '.' . $extension;
        $stemLimit = self::MAX_NAME_LENGTH - mb_strlen($suffix, 'UTF-8');

        return mb_substr(pathinfo($cleaned, PATHINFO_FILENAME), 0, max(1, $stemLimit), 'UTF-8') . $suffix;
    }
}
