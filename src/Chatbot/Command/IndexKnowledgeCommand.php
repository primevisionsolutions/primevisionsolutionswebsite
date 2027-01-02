<?php

declare(strict_types=1);

namespace App\Chatbot\Command;

use App\Chatbot\Service\KnowledgeBuilder;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;

/**
 * Reconstruit la mémoire du chatbot depuis la console.
 */
final class IndexKnowledgeCommand implements CommandInterface
{
    public function __construct(
        private readonly KnowledgeBuilder $builder,
    ) {
    }

    public function name(): string
    {
        return 'app:chatbot:index';
    }

    public function description(): string
    {
        return 'Reconstruit la mémoire du chatbot à partir du contenu publié.';
    }

    /** @param list<string> $arguments */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $output->info(sprintf('%d extraits enregistrés.', $this->builder->rebuild()));

        return 0;
    }
}
