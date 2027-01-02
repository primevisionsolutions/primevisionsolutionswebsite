<?php

declare(strict_types=1);

namespace App\Shared\Repository;

use App\Shared\Legacy\LegacyConnectionConfig;
use PDO;
use PDOException;
use RuntimeException;

/**
 * Lit les demandes, candidatures et abonnés de l'ancienne base via une seconde connexion PDO forcée en lecture seule.
 *
 * @phpstan-type LegacySnapshot array{
 *     tables: array{contact_requests: bool, career_applications: bool, newsletter_subscribers: bool},
 *     contact_requests: list<array<string, mixed>>,
 *     career_applications: list<array<string, mixed>>,
 *     newsletter_subscribers: list<array<string, mixed>>
 * }
 */
final class LegacySourceRepository
{
    /**
     * @return LegacySnapshot
     */
    public function readAll(LegacyConnectionConfig $config): array
    {
        $pdo = $this->openReadOnlyConnection($config);
        $tables = $this->detectLegacyTables($pdo);
        if (!$tables['contact_requests'] && !$tables['career_applications'] && !$tables['newsletter_subscribers']) {
            throw new RuntimeException(
                'Aucune table ancienne trouvée (contact_requests, career_applications, newsletter_subscribers). Vérifiez --db-name.',
            );
        }

        return [
            'tables' => $tables,
            'contact_requests' => $tables['contact_requests']
                ? $this->queryAll($pdo, 'SELECT * FROM contact_requests ORDER BY id ASC')
                : [],
            'career_applications' => $tables['career_applications']
                ? $this->queryAll($pdo, 'SELECT * FROM career_applications ORDER BY id ASC')
                : [],
            'newsletter_subscribers' => $tables['newsletter_subscribers']
                ? $this->queryAll($pdo, 'SELECT * FROM newsletter_subscribers ORDER BY id ASC')
                : [],
        ];
    }

    private function openReadOnlyConnection(LegacyConnectionConfig $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config->dbHost,
            $config->dbPort,
            $config->dbName,
        );

        try {
            $pdo = new PDO($dsn, $config->dbUser, $config->dbPassword, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET NAMES utf8mb4");
            $pdo->exec("SET TIME_ZONE = '+00:00'");
            $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            $pdo->exec('START TRANSACTION READ ONLY');
        } catch (PDOException) {
            throw new RuntimeException('Impossible d’ouvrir la connexion en lecture seule vers l’ancienne base.');
        }

        return $pdo;
    }

    /**
     * @return array{contact_requests: bool, career_applications: bool, newsletter_subscribers: bool}
     */
    private function detectLegacyTables(PDO $pdo): array
    {
        $found = [];
        foreach ($this->queryAll($pdo, 'SHOW TABLES') as $row) {
            $first = reset($row);
            if (is_string($first)) {
                $found[strtolower($first)] = true;
            }
        }

        return [
            'contact_requests' => isset($found['contact_requests']),
            'career_applications' => isset($found['career_applications']),
            'newsletter_subscribers' => isset($found['newsletter_subscribers']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryAll(PDO $pdo, string $sql): array
    {
        $stmt = $pdo->query($sql);
        if ($stmt === false) {
            return [];
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }
}
