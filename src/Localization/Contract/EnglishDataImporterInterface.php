<?php

declare(strict_types=1);

namespace App\Localization\Contract;

use App\Core\Console\ConsoleOutput;

/**
 * Importe les traductions anglaises livrées avec le site pour un module, sans écraser l'existant.
 */
interface EnglishDataImporterInterface
{
    public function importEnglish(ConsoleOutput $output): void;
}
