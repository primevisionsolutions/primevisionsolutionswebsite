<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use App\Core\Database\Database;
use App\Core\Database\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie que toutes les migrations passent sur une base de test vide et sont idempotentes.
 */
final class MigrationsTest extends TestCase
{
    public function testAllMigrationsRunOnEmptyDatabaseAndAreIdempotent(): void
    {
        $dbName = (string) ($_SERVER['DB_NAME'] ?? '');
        self::assertNotSame('', $dbName);
        self::assertStringEndsWith('_test', $dbName, 'La base de test doit se terminer par _test.');

        $database = new Database(
            host: (string) ($_SERVER['DB_HOST'] ?? '127.0.0.1'),
            port: (int) ($_SERVER['DB_PORT'] ?? 3306),
            name: $dbName,
            user: (string) ($_SERVER['DB_USER'] ?? 'root'),
            password: (string) ($_SERVER['DB_PASSWORD'] ?? ''),
        );

        $this->dropAllTables($database, $dbName);

        $migrationsDir = dirname(__DIR__, 2) . '/migrations';
        $files = glob($migrationsDir . '/*.php') ?: [];
        sort($files, SORT_STRING);
        $expectedVersions = array_map(static fn (string $f): string => basename($f, '.php'), $files);
        self::assertNotEmpty($expectedVersions);

        $migrator = new Migrator($database, $migrationsDir);
        $applied = $migrator->migrate();

        self::assertSame($expectedVersions, $applied);
        self::assertSame([], $migrator->migrate(), 'Une seconde exécution ne doit rien réappliquer.');
    }

    private function dropAllTables(Database $database, string $dbName): void
    {
        $rows = $database->fetchAll(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema AND TABLE_TYPE = :type',
            ['schema' => $dbName, 'type' => 'BASE TABLE'],
        );

        if ($rows === []) {
            return;
        }

        $database->execute('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($rows as $row) {
                $table = (string) $row['TABLE_NAME'];
                if (preg_match('/^[A-Za-z0-9_]+$/', $table) !== 1) {
                    self::fail(sprintf('Nom de table inattendu : %s', $table));
                }
                $database->execute('DROP TABLE `' . $table . '`');
            }
        } finally {
            $database->execute('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
