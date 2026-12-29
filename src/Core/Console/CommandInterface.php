<?php

declare(strict_types=1);

namespace App\Core\Console;

/**
 * Contrat d'une commande exécutée via bin/console.
 */
interface CommandInterface
{
    public function name(): string;

    public function description(): string;

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int;
}
