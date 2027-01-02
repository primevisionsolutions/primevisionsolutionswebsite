<?php

declare(strict_types=1);

namespace App\Localization\Command;

use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;
use App\Localization\Contract\EnglishDataImporterInterface;

/**
 * Importe les traductions anglaises des données (formules, réalisations, médias) sans écraser les modifications du dashboard.
 */
final class ImportEnglishDataCommand implements CommandInterface
{
    /**
     * @param list<EnglishDataImporterInterface> $importers
     */
    public function __construct(
        private readonly Database $database,
        private readonly array $importers,
    ) {
    }

    public function name(): string
    {
        return 'app:import:english-data';
    }

    public function description(): string
    {
        return 'Ajoute les traductions anglaises manquantes des formules, réalisations et médias (idempotent).';
    }

    /** @param list<string> $arguments */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $this->database->transaction(function () use ($output): void {
            foreach ($this->importers as $importer) {
                $importer->importEnglish($output);
            }
        });

        return 0;
    }
}
