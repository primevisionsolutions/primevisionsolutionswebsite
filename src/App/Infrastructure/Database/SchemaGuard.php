<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

/**
 * Évite de rejouer à chaque requête les « CREATE TABLE IF NOT EXISTS » / « ALTER TABLE » de vérification.
 *
 * Une fois un schéma vérifié, un marqueur est écrit dans storage/cache. Il est propre à la base de
 * données (empreinte du DSN) et à la version du code (date de modification du fichier qui déclare le
 * schéma) : après un déploiement ou un changement de base, la vérification est donc rejouée une fois.
 */
final class SchemaGuard
{
    public function __construct(
        private readonly string $markerDir,
        private readonly string $connectionFingerprint,
    ) {
    }

    public function isVerified(string $schema, string $sourceFile): bool
    {
        return is_file($this->markerFile($schema, $sourceFile));
    }

    public function markVerified(string $schema, string $sourceFile): void
    {
        if (!is_dir($this->markerDir) || !is_writable($this->markerDir)) {
            return; // sans cache inscriptible, la vérification reste simplement faite à chaque requête
        }
        $file = $this->markerFile($schema, $sourceFile);
        $tmp = $file.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (@file_put_contents($tmp, (string) time()) !== false) {
            @rename($tmp, $file);
        }
    }

    private function markerFile(string $schema, string $sourceFile): string
    {
        $version = (string) @filemtime($sourceFile);
        $key = hash('sha256', $this->connectionFingerprint.'|'.$schema.'|'.$version);

        return rtrim($this->markerDir, '/').'/schema_'.preg_replace('/[^a-z0-9_-]/i', '', $schema).'_'.substr($key, 0, 16).'.ok';
    }
}
