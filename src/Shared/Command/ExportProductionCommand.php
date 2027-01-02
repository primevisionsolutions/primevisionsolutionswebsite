<?php

declare(strict_types=1);

namespace App\Shared\Command;

use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Shared\Export\ProductionContentInspector;
use App\Shared\Export\ProductionSqlDumpBuilder;
use InvalidArgumentException;
use RuntimeException;

/**
 * Exporte la structure complète et les données publiques de la base locale vers un dossier hors du dépôt.
 */
final class ExportProductionCommand implements CommandInterface
{
    public const string SQL_FILENAME = 'production-export.sql';

    public const string MEDIA_FILENAME = 'production-media.txt';

    public function __construct(
        private readonly ProductionSqlDumpBuilder $dumpBuilder,
        private readonly ProductionContentInspector $inspector,
        private readonly string $projectRoot,
    ) {
    }

    public function name(): string
    {
        return 'app:export:production';
    }

    public function description(): string
    {
        return 'Exporte la base locale pour la production dans un dossier hors du dépôt et liste les médias à envoyer.';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        try {
            $rawDir = $this->parseOutputDir($arguments);
            $targetDir = $this->resolveOutsideProjectRoot($rawDir);
            $bundle = $this->dumpBuilder->build();
            $inspection = $this->inspector->inspect($bundle['kept_data']);
            $this->writeExportFiles($targetDir, $bundle['sql'], $inspection['media_files']);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $output->error($exception->getMessage());

            return 1;
        }

        $this->printReport($output, $targetDir, $bundle['tables'], $inspection['warnings'], $inspection['media_files']);

        return 0;
    }

    /**
     * @param list<string> $arguments
     */
    private function parseOutputDir(array $arguments): string
    {
        $outputDir = '';
        $count = count($arguments);
        for ($i = 0; $i < $count; $i++) {
            $arg = $arguments[$i];
            if (str_starts_with($arg, '--output-dir=')) {
                $outputDir = trim(substr($arg, strlen('--output-dir=')));
                continue;
            }
            if ($arg === '--output-dir' && isset($arguments[$i + 1])) {
                $outputDir = trim($arguments[++$i]);
                continue;
            }
            throw new InvalidArgumentException(sprintf(
                'Option inconnue ou incomplète : %s. Usage : php bin/console app:export:production --output-dir=<dossier-hors-depot>',
                $arg,
            ));
        }
        if ($outputDir === '') {
            throw new InvalidArgumentException(
                'Option --output-dir obligatoire. Usage : php bin/console app:export:production --output-dir=<dossier-hors-depot>',
            );
        }

        return $outputDir;
    }

    private function resolveOutsideProjectRoot(string $rawPath): string
    {
        $repoReal = realpath($this->projectRoot);
        if ($repoReal === false) {
            throw new RuntimeException('Racine du dépôt introuvable.');
        }

        $candidate = $this->isAbsolutePath($rawPath)
            ? $rawPath
            : (getcwd() ?: $repoReal) . DIRECTORY_SEPARATOR . $rawPath;

        $normalizedTarget = $this->normalizeCanonicalPath($candidate);
        $normalizedRepo = $this->normalizeForComparison($repoReal);
        $cmpTarget = $this->normalizeForComparison($normalizedTarget);

        if ($cmpTarget === $normalizedRepo || str_starts_with($cmpTarget, $normalizedRepo . '/')) {
            throw new InvalidArgumentException(
                'Refus d’exporter dans le dépôt Git : choisissez un dossier situé hors du projet.',
            );
        }

        return $normalizedTarget;
    }

    private function normalizeCanonicalPath(string $path): string
    {
        $clean = str_replace('\\', '/', rtrim($path, "/\\ \t\r\n"));
        $prefix = '';
        if (preg_match('/^([A-Za-z]:)(\/.*|$)/', $clean, $m) === 1) {
            $prefix = $m[1];
            $clean = $m[2];
        } elseif (str_starts_with($clean, '/')) {
            $prefix = '/';
        }

        $stack = [];
        foreach (explode('/', $clean) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($stack);
                continue;
            }
            $stack[] = $part;
        }

        $tail = [];
        while ($stack !== []) {
            $probe = ($prefix === '/' ? '/' : $prefix . '/') . implode('/', $stack);
            if (file_exists($probe)) {
                $real = realpath($probe);
                if ($real === false) {
                    throw new InvalidArgumentException(sprintf('Chemin de dossier invalide : %s', $path));
                }

                return $tail === [] ? $real : rtrim($real, '/\\') . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $tail);
            }
            array_unshift($tail, (string) array_pop($stack));
        }

        $rootProbe = $prefix === '/' ? '/' : $prefix . '/';
        $realRoot = $prefix !== '' ? realpath($rootProbe) : false;
        if ($realRoot === false) {
            throw new InvalidArgumentException(sprintf('Chemin de dossier invalide : %s', $path));
        }

        return $tail === [] ? $realRoot : rtrim($realRoot, '/\\') . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $tail);
    }

    private function normalizeForComparison(string $path): string
    {
        $slash = rtrim(str_replace('\\', '/', $path), '/');

        return DIRECTORY_SEPARATOR === '\\' ? strtolower($slash) : $slash;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1;
    }

    /**
     * @param list<string> $mediaFiles
     */
    private function writeExportFiles(string $targetDir, string $sql, array $mediaFiles): void
    {
        if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
            throw new RuntimeException(sprintf('Impossible de créer le dossier d’export : %s', $targetDir));
        }

        $sqlPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . self::SQL_FILENAME;
        if (file_put_contents($sqlPath, $sql, LOCK_EX) === false) {
            throw new RuntimeException(sprintf('Échec d’écriture du fichier SQL : %s', $sqlPath));
        }

        $mediaPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . self::MEDIA_FILENAME;
        $mediaContent = $mediaFiles === [] ? '' : implode("\n", $mediaFiles) . "\n";
        if (file_put_contents($mediaPath, $mediaContent, LOCK_EX) === false) {
            throw new RuntimeException(sprintf('Échec d’écriture de la liste des médias : %s', $mediaPath));
        }
    }

    /**
     * @param list<array{table: string, kept: bool, exported_rows: int, local_rows: int, reason: string}> $tables
     * @param list<string> $warnings
     * @param list<string> $mediaFiles
     */
    private function printReport(
        ConsoleOutput $output,
        string $targetDir,
        array $tables,
        array $warnings,
        array $mediaFiles,
    ): void {
        $sep = DIRECTORY_SEPARATOR;
        $output->info('Export SQL écrit : ' . rtrim($targetDir, '/\\') . $sep . self::SQL_FILENAME);
        $output->info('Liste des médias : ' . rtrim($targetDir, '/\\') . $sep . self::MEDIA_FILENAME);
        $output->info(sprintf('Tables traitées (%d) :', count($tables)));
        foreach ($tables as $entry) {
            $line = $entry['kept']
                ? sprintf('  [GARDÉE] %-26s %d ligne(s) exportée(s) — %s', $entry['table'], $entry['exported_rows'], $entry['reason'])
                : sprintf('  [VIDÉE]  %-26s 0 exportée (%d locale(s)) — %s', $entry['table'], $entry['local_rows'], $entry['reason']);
            $output->info($line);
        }

        $output->info(sprintf('Contenus à vérifier dans le dashboard avant export (%d) :', count($warnings)));
        if ($warnings === []) {
            $output->info('  Aucun contenu d’essai détecté.');
        } else {
            foreach ($warnings as $warning) {
                $output->info('  - ' . $warning);
            }
        }

        $output->info(sprintf('Fichiers de public/media/ à envoyer en production (%d) :', count($mediaFiles)));
        foreach ($mediaFiles as $file) {
            $output->info('  - ' . $file);
        }
    }
}
