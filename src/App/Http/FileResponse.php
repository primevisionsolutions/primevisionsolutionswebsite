<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Fabriques des réponses de téléchargement (PDF) et des messages texte des points d'entrée de fichiers.
 */
final class FileResponse
{
    public static function pdf(string $binary, string $filename): Response
    {
        return new Response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.str_replace(['"', '\\'], '', $filename).'"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public static function text(int $status, string $message): Response
    {
        return new Response($message, $status, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
