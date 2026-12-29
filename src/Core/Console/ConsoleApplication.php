<?php

declare(strict_types=1);

namespace App\Core\Console;

/**
 * Recherche et exécute une commande enregistrée à partir des arguments CLI.
 */
final class ConsoleApplication
{
    /** @var array<string, CommandInterface> */
    private array $commands = [];

    /**
     * @param list<CommandInterface> $commands
     */
    public function __construct(array $commands)
    {
        foreach ($commands as $command) {
            $this->commands[$command->name()] = $command;
        }
    }

    /**
     * @param list<string> $argv
     */
    public function run(array $argv, ConsoleOutput $output): int
    {
        $name = $argv[1] ?? '';
        if ($name === '' || $name === 'list' || $name === '--help') {
            $this->printList($output);

            return 0;
        }

        $command = $this->commands[$name] ?? null;
        if ($command === null) {
            $output->error(sprintf('Commande inconnue : %s', $name));

            return 1;
        }

        $arguments = array_values(array_slice($argv, 2));

        return $command->run($arguments, $output);
    }

    private function printList(ConsoleOutput $output): void
    {
        $output->info('Commandes disponibles :');
        ksort($this->commands);
        foreach ($this->commands as $command) {
            $output->info(sprintf('  %-24s %s', $command->name(), $command->description()));
        }
    }
}
