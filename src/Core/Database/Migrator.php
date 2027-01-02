<?php

declare(strict_types=1);

namespace App\Core\Database;

use RuntimeException;

/**
 * Applique les migrations SQL numérotées et trace chaque version dans schema_migration.
 */
final class Migrator
{
    public function __construct(
        private readonly Database $database,
        private readonly string $migrationsDir,
    ) {
    }

    /**
     * @return list<string>
     */
    public function migrate(): array
    {
        $this->ensureSchemaTable();
        $applied = $this->appliedVersions();
        $files = glob(rtrim($this->migrationsDir, '/\\') . '/*.php') ?: [];
        sort($files, SORT_STRING);

        $executed = [];
        foreach ($files as $file) {
            $version = basename($file, '.php');
            if (isset($applied[$version])) {
                continue;
            }
            $this->applyFile($file, $version);
            $executed[] = $version;
        }

        return $executed;
    }

    private function ensureSchemaTable(): void
    {
        $this->database->execute(
            'CREATE TABLE IF NOT EXISTS schema_migration (
                version VARCHAR(190) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
    }

    /**
     * @return array<string, true>
     */
    private function appliedVersions(): array
    {
        $rows = $this->database->fetchAll('SELECT version FROM schema_migration');
        $versions = [];
        foreach ($rows as $row) {
            $versions[(string) $row['version']] = true;
        }

        return $versions;
    }

    private function applyFile(string $file, string $version): void
    {
        $statements = require $file;
        if (!is_array($statements)) {
            throw new RuntimeException(sprintf('La migration %s doit retourner un tableau SQL.', $version));
        }

        foreach ($statements as $sql) {
            if (!is_string($sql) || trim($sql) === '') {
                continue;
            }
            $this->database->execute($sql);
        }

        $this->database->execute(
            'INSERT INTO schema_migration (version, applied_at) VALUES (:version, UTC_TIMESTAMP())',
            ['version' => $version],
        );
    }
}
