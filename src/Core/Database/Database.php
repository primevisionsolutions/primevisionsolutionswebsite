<?php

declare(strict_types=1);

namespace App\Core\Database;

use Closure;
use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

/**
 * Fournit un accès PDO à MySQL ou MariaDB avec requêtes préparées réelles et transactions.
 */
final class Database
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $name,
        private readonly string $user,
        private readonly string $password,
    ) {
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = $this->connection()->prepare($sql);
        $this->bindParameters($statement, $params);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->connection()->prepare($sql);
        $this->bindParameters($statement, $params);
        $statement->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        $statement = $this->connection()->prepare($sql);
        $this->bindParameters($statement, $params);
        $statement->execute();

        return $statement->rowCount();
    }

    public function lastInsertId(): int
    {
        return (int) $this->connection()->lastInsertId();
    }

    public function transaction(Closure $work): mixed
    {
        $pdo = $this->connection();
        $started = !$pdo->inTransaction();
        if ($started) {
            $pdo->beginTransaction();
        }

        try {
            $result = $work($this);
            if ($started) {
                $pdo->commit();
                $started = false;
            }

            return $result;
        } catch (Throwable $exception) {
            if ($started) {
                $this->rollBackIfActive($pdo);
            }
            throw $exception;
        }
    }

    private function rollBackIfActive(PDO $pdo): void
    {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    private function connection(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        if ($this->host === '' || $this->name === '' || $this->user === '') {
            throw new RuntimeException('Configuration de la base de données incomplète.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $this->host,
            $this->port,
            $this->name,
        );

        $this->pdo = new PDO($dsn, $this->user, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return $this->pdo;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    private function bindParameters(PDOStatement $statement, array $params): void
    {
        foreach ($params as $key => $value) {
            $parameter = is_int($key) ? $key + 1 : $key;
            $type = match (true) {
                $value === null => PDO::PARAM_NULL,
                is_bool($value) => PDO::PARAM_BOOL,
                is_int($value) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            };
            $bound = $type === PDO::PARAM_STR ? (string) $value : $value;
            $statement->bindValue($parameter, $bound, $type);
        }
    }
}
