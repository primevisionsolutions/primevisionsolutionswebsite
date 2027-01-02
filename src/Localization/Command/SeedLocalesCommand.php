<?php

declare(strict_types=1);

namespace App\Localization\Command;

use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Localization\Repository\LocaleRepository;

/**
 * Insère les trois langues initiales (fr active/indexable, en active hors indexation, it inactive).
 */
final class SeedLocalesCommand implements CommandInterface
{
    public function __construct(
        private readonly LocaleRepository $repository,
    ) {
    }

    public function name(): string
    {
        return 'app:seed:locales';
    }

    public function description(): string
    {
        return 'Initialise les langues de départ (français et anglais actifs, italien inactif).';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $locales = [
            ['code' => 'fr', 'label' => 'Français', 'default' => true, 'active' => true, 'indexable' => true, 'position' => 1],
            ['code' => 'en', 'label' => 'English', 'default' => false, 'active' => true, 'indexable' => false, 'position' => 2],
            ['code' => 'it', 'label' => 'Italiano', 'default' => false, 'active' => false, 'indexable' => false, 'position' => 3],
        ];

        foreach ($locales as $item) {
            $added = $this->repository->insertIfMissing(
                code: $item['code'],
                label: $item['label'],
                isDefault: $item['default'],
                isActive: $item['active'],
                isIndexable: $item['indexable'],
                position: $item['position'],
            );
            $status = $added ? 'ajouté' : 'déjà présent';
            $output->info(sprintf('Langue %s : %s', $item['code'], $status));
        }

        return 0;
    }
}
