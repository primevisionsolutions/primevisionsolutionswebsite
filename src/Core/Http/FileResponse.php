<?php

declare(strict_types=1);

namespace App\Core\Http;

use RuntimeException;

/**
 * Réponse HTTP qui diffuse un fichier local (téléchargement ou contenu inline).
 */
final class FileResponse extends Response
{
    public function __construct(
        private readonly string $filePath,
        string $downloadName,
        string $mimeType = 'application/octet-stream',
        bool $inline = false,
    ) {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('Fichier introuvable pour la réponse HTTP.');
        }

        $safeName = str_replace(['"', "\r", "\n", '\\', '/'], '_', $downloadName);
        $disposition = $inline ? 'inline' : 'attachment';

        parent::__construct('', 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => sprintf('%s; filename="%s"', $disposition, $safeName),
            'Content-Length' => (string) (filesize($filePath) ?: 0),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode());
            foreach ($this->headers() as $name => $value) {
                header(sprintf('%s: %s', $name, $value), true);
            }
            foreach ($this->cookies() as $cookie) {
                header('Set-Cookie: ' . $cookie->toHeaderValue(), false);
            }
        }

        readfile($this->filePath);
    }
}
