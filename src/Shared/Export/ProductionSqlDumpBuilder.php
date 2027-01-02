<?php

declare(strict_types=1);

namespace App\Shared\Export;

use App\Shared\Repository\ProductionExportRepository;
use RuntimeException;

/**
 * Construit le script SQL complet d'export de production et le bilan table par table.
 *
 * @phpstan-type TableReport array{table: string, kept: bool, exported_rows: int, local_rows: int, reason: string}
 * @phpstan-type ExportBundle array{sql: string, tables: list<TableReport>, kept_data: array<string, list<array<string, mixed>>>}
 */
final class ProductionSqlDumpBuilder
{
    private const int INSERT_BATCH_SIZE = 100;

    public function __construct(
        private readonly ProductionExportRepository $repository,
        private readonly ProductionTablePolicy $policy,
    ) {
    }

    /**
     * @return ExportBundle
     */
    public function build(): array
    {
        $this->assertTablesMatchPolicy($this->repository->listBaseTables());

        $chunks = [
            "-- Export de production Prime Vision Solutions\n",
            "SET NAMES utf8mb4;\n",
            "SET TIME_ZONE = '+00:00';\n",
            "SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO';\n",
            "SET FOREIGN_KEY_CHECKS = 0;\n\n",
        ];

        $reports = [];
        $keptData = [];
        /** @var array<string, array<int, true>> $keptIds */
        $keptIds = [];

        foreach ($this->policy->orderedTables() as $table) {
            $rule = $this->policy->rule($table);
            if ($rule === null) {
                continue;
            }
            $this->exportOneTable($table, $rule, $chunks, $reports, $keptData, $keptIds);
        }

        $chunks[] = "SET FOREIGN_KEY_CHECKS = 1;\n";

        return [
            'sql' => implode('', $chunks),
            'tables' => $reports,
            'kept_data' => $keptData,
        ];
    }

    /**
     * @param list<string> $actualTables
     */
    private function assertTablesMatchPolicy(array $actualTables): void
    {
        foreach ($actualTables as $actual) {
            if (!$this->policy->isKnown($actual)) {
                throw new RuntimeException(sprintf(
                    'Table inconnue dans la base locale : %s. Export arrêté.',
                    $actual,
                ));
            }
        }

        $actualMap = array_fill_keys($actualTables, true);
        foreach ($this->policy->orderedTables() as $expected) {
            if (!isset($actualMap[$expected])) {
                throw new RuntimeException(sprintf(
                    'Table attendue manquante dans la base locale : %s. Exécutez php bin/console migrate avant l’export.',
                    $expected,
                ));
            }
        }
    }

    /**
     * @param array{keep: bool, reason: string, nullify: list<string>, fk_checks: array<string, string>} $rule
     * @param list<string> $chunks
     * @param list<TableReport> $reports
     * @param array<string, list<array<string, mixed>>> $keptData
     * @param array<string, array<int, true>> $keptIds
     */
    private function exportOneTable(
        string $table,
        array $rule,
        array &$chunks,
        array &$reports,
        array &$keptData,
        array &$keptIds,
    ): void {
        $ddl = $this->repository->showCreateTable($table);
        $chunks[] = $this->repository->buildTableDdlSql($table, $ddl, !$rule['keep']);

        if (!$rule['keep']) {
            $localCount = $this->repository->countRows($table);
            $chunks[] = "\n";
            $reports[] = [
                'table' => $table,
                'kept' => false,
                'exported_rows' => 0,
                'local_rows' => $localCount,
                'reason' => $rule['reason'],
            ];

            return;
        }

        $columns = $this->repository->listColumns($table);
        $colNames = array_map(static fn (array $c): string => $c['name'], $columns);
        $nullableMap = [];
        foreach ($columns as $col) {
            $nullableMap[$col['name']] = $col['nullable'];
        }

        $rawRows = $this->repository->fetchRows($table, $colNames);
        $sanitized = $this->sanitizeRows($rawRows, $rule['nullify'], $rule['fk_checks'], $nullableMap, $keptIds);
        $keptData[$table] = $sanitized;
        $keptIds[$table] = $this->extractPrimaryIds($sanitized);

        foreach (array_chunk($sanitized, self::INSERT_BATCH_SIZE) as $batch) {
            $chunks[] = $this->repository->buildInsertBatchSql($table, $columns, $batch);
        }
        $chunks[] = "\n";

        $reports[] = [
            'table' => $table,
            'kept' => true,
            'exported_rows' => count($sanitized),
            'local_rows' => count($rawRows),
            'reason' => $rule['reason'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<string> $nullify
     * @param array<string, string> $fkChecks
     * @param array<string, bool> $nullableMap
     * @param array<string, array<int, true>> $keptIds
     * @return list<array<string, mixed>>
     */
    private function sanitizeRows(
        array $rows,
        array $nullify,
        array $fkChecks,
        array $nullableMap,
        array $keptIds,
    ): array {
        $result = [];
        foreach ($rows as $row) {
            foreach ($nullify as $col) {
                if (array_key_exists($col, $row)) {
                    $row[$col] = null;
                }
            }
            if (!$this->applyForeignKeyChecks($row, $fkChecks, $nullableMap, $keptIds)) {
                continue;
            }
            $result[] = $row;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, string> $fkChecks
     * @param array<string, bool> $nullableMap
     * @param array<string, array<int, true>> $keptIds
     */
    private function applyForeignKeyChecks(
        array &$row,
        array $fkChecks,
        array $nullableMap,
        array $keptIds,
    ): bool {
        foreach ($fkChecks as $col => $targetTable) {
            if (!isset($row[$col])) {
                continue;
            }
            $targetId = (int) $row[$col];
            if (isset($keptIds[$targetTable][$targetId])) {
                continue;
            }
            if (!($nullableMap[$col] ?? false)) {
                return false;
            }
            $row[$col] = null;
        }

        return true;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, true>
     */
    private function extractPrimaryIds(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            if (isset($row['id'])) {
                $ids[(int) $row['id']] = true;
            }
        }

        return $ids;
    }
}
