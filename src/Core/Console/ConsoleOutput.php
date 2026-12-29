<?php

declare(strict_types=1);

namespace App\Core\Console;

/**
 * Écrit des messages lisibles sur la sortie standard ou d'erreur en CLI.
 */
final class ConsoleOutput
{
    public function info(string $message): void
    {
        fwrite(STDOUT, $message . PHP_EOL);
    }

    public function error(string $message): void
    {
        fwrite(STDERR, $message . PHP_EOL);
    }
}
