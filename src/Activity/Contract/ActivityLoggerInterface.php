<?php

declare(strict_types=1);

namespace App\Activity\Contract;

/**
 * Contrat de journalisation des actions du tableau de bord sans donnée personnelle.
 */
interface ActivityLoggerInterface
{
    /**
     * @param array<string, scalar|null> $context
     */
    public function log(string $action, string $target, array $context = []): void;
}
