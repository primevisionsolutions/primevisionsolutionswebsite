<?php

declare(strict_types=1);

namespace App\Core\Database;

use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;

/**
 * Commande console exécutant les migrations de base de données en attente.
 */
final class MigrateCommand implements CommandInterface
{
    public function __construct(
        private readonly Migrator $migrator,
    ) {
    }

    public function name(): string
    {
        return 'migrate';
    }

    public function description(): string
    {
        return 'Applique les migrations SQL en attente sur la base de données.';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $applied = $this->migrator->migrate();
        if ($applied === []) {
            $output->info('Aucune migration à appliquer.');

            return 0;
        }

        foreach ($applied as $version) {
            $output->info(sprintf('Migration appliquée : %s', $version));
        }

        return 0;
    }
}
