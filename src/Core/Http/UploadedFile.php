<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Représente un fichier envoyé dans une requête HTTP multipart.
 */
final readonly class UploadedFile
{
    public function __construct(
        public string $originalName,
        public string $tmpPath,
        public string $clientMimeType,
        public int $size,
        public int $error,
    ) {
    }

    public function isValid(): bool
    {
        return $this->error === UPLOAD_ERR_OK
            && $this->tmpPath !== ''
            && is_uploaded_file($this->tmpPath);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->originalName, PATHINFO_EXTENSION));
    }
}
