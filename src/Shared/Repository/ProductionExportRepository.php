<?php

declare(strict_types=1);

namespace App\Shared\Repository;

use App\Core\Database\Database;
use InvalidArgumentException;
use RuntimeException;

/**
 * Lit en lecture seule la structure et les lignes de la base locale pour construire l'export de production.
 *
 * @phpstan-type ColumnMeta array{name: string, type: string, nullable: bool}
 */
final class ProductionExportRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * @return list<string>
     */
    public function listBaseTables(): array
    {
        $rows = $this->database->fetchAll("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $tables = [];
        foreach ($rows as $row) {
            $first = reset($row);
            if (is_string($first) && $first !== '') {
                $tables[] = $first;
            }
        }
        sort($tables, SORT_STRING);

        return $tables;
    }

    public function showCreateTable(string $table): string
    {
        $safe = $this->assertIdentifier($table);
        $row = $this->database->fetchOne('SHOW CREATE TABLE `' . $safe . '`');
        $ddl = is_array($row) ? ($row['Create Table'] ?? null) : null;
        if (!is_string($ddl) || $ddl === '') {
            throw new RuntimeException(sprintf('Impossible de lire la structure de la table %s.', $table));
        }

        return $ddl;
    }

    /**
     * @return list<ColumnMeta>
     */
    public function listColumns(string $table): array
    {
        $safe = $this->assertIdentifier($table);
        $rows = $this->database->fetchAll('SHOW COLUMNS FROM `' . $safe . '`');
        $columns = [];
        foreach ($rows as $row) {
            $name = (string) ($row['Field'] ?? '');
            if ($name === '') {
                continue;
            }
            $columns[] = [
                'name' => $name,
                'type' => strtolower((string) ($row['Type'] ?? '')),
                'nullable' => strtoupper((string) ($row['Null'] ?? 'NO')) === 'YES',
            ];
        }

        return $columns;
    }

    public function countRows(string $table): int
    {
        $safe = $this->assertIdentifier($table);
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM `' . $safe . '`');

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param list<string> $columnNames
     * @return list<array<string, mixed>>
     */
    public function fetchRows(string $table, array $columnNames): array
    {
        $safe = $this->assertIdentifier($table);
        $orderClause = in_array('id', $columnNames, true) ? ' ORDER BY `id` ASC' : '';

        return $this->database->fetchAll('SELECT * FROM `' . $safe . '`' . $orderClause);
    }

    public function formatSqlLiteral(mixed $value, string $columnType): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        $isIntegerType = preg_match('/\b(tinyint|smallint|mediumint|int|bigint)\b/', $columnType) === 1;
        if ($isIntegerType && (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/D', $value) === 1))) {
            return (string) $value;
        }

        $escaped = strtr((string) $value, [
            '\\' => '\\\\',
            "'" => "\\'",
            "\0" => '\\0',
            "\n" => '\\n',
            "\r" => '\\r',
            "\x1a" => '\\Z',
        ]);

        return "'" . $escaped . "'";
    }

    public function buildTableDdlSql(string $table, string $createTableDdl, bool $resetAutoIncrement): string
    {
        $safe = $this->assertIdentifier($table);
        $ddl = $resetAutoIncrement
            ? (preg_replace('/\s+AUTO_INCREMENT=\d+\b/i', '', $createTableDdl) ?? $createTableDdl)
            : $createTableDdl;

        return sprintf("DROP TABLE IF EXISTS `%s`;\n%s;\n", $safe, rtrim($ddl, "; \t\r\n"));
    }

    /**
     * @param list<ColumnMeta> $columns
     * @param list<array<string, mixed>> $rows
     */
    public function buildInsertBatchSql(string $table, array $columns, array $rows): string
    {
        if ($rows === [] || $columns === []) {
            return '';
        }
        $safe = $this->assertIdentifier($table);
        $quotedCols = array_map(
            fn (array $col): string => '`' . $this->assertIdentifier($col['name']) . '`',
            $columns,
        );
        $header = 'INSERT INTO `' . $safe . '` (' . implode(', ', $quotedCols) . ") VALUES\n";

        $tuples = [];
        foreach ($rows as $row) {
            $values = [];
            foreach ($columns as $col) {
                $val = array_key_exists($col['name'], $row) ? $row[$col['name']] : null;
                $values[] = $this->formatSqlLiteral($val, $col['type']);
            }
            $tuples[] = '(' . implode(', ', $values) . ')';
        }

        return $header . implode(",\n", $tuples) . ";\n";
    }

    private function assertIdentifier(string $identifier): string
    {
        if (preg_match('/^[A-Za-z0-9_]+$/D', $identifier) !== 1) {
            throw new InvalidArgumentException(sprintf('Identifiant SQL invalide : %s', $identifier));
        }

        return $identifier;
    }
}
