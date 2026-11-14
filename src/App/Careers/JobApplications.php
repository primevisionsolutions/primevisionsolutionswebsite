<?php

declare(strict_types=1);

namespace App\Careers;

/**
 * Candidatures : contrôle et stockage du CV, enregistrement de la candidature (et notifications associées).
 */
final class JobApplications
{
    public function __construct(private readonly string $libraryFile) {}

    /**
     * Vérifie le CV envoyé (PDF, DOC ou DOCX, 5 Mo au plus, type réel contrôlé).
     *
     * @param array<mixed> $file entrée de $_FILES
     *
     * @return array<string, mixed> ['ok' => bool, 'error' => 'missing'|'size'|'format'|'upload', …]
     */
    public function checkCv(array $file): array
    {
        $this->load();

        return \App\Careers\CareerStore::validateCv($file);
    }

    /**
     * Range le CV hors de la racine web ; retourne le nom de stockage, ou null en cas d'échec.
     *
     * @param array<string, mixed> $checked résultat de checkCv()
     */
    public function storeCv(array $checked): ?string
    {
        $tmp = $checked['tmp'] ?? null;
        $ext = $checked['ext'] ?? null;
        if (!is_string($tmp) || !is_string($ext)) {
            return null;
        }
        $this->load();

        return \App\Careers\CareerStore::storeCv(['tmp' => $tmp, 'ext' => $ext]);
    }

    public function discardCv(string $storedName): void
    {
        $this->load();
        if (preg_match('/^[A-Za-z0-9._-]+$/', $storedName)) {
            @unlink(\App\Careers\CareerStore::cvDir().'/'.$storedName);
        }
    }

    /**
     * Enregistre la candidature ; retourne la candidature créée (référence, coordonnées) ou null.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $offer
     *
     * @return array<string, mixed>|null
     */
    public function submit(array $data, array $offer): ?array
    {
        $this->load();

        return \App\Careers\CareerStore::submitApplication($data, $offer);
    }

    private function load(): void
    {
        require_once $this->libraryFile;
    }
}
