<?php

declare(strict_types=1);

namespace App\Activity\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Activity\Repository\ActivityLogRepository;

/**
 * Inscrit les actions sans donnée personnelle dans activity_log avec l'identifiant du compte courant.
 */
final class ActivityLogger implements ActivityLoggerInterface
{
    public function __construct(
        private readonly ActivityLogRepository $repository,
        private readonly CurrentAccountInterface $currentAccount,
    ) {
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function log(string $action, string $target, array $context = []): void
    {
        $this->repository->insert(
            accountId: $this->currentAccount->id(),
            action: $action,
            target: $target,
            context: $context,
        );
    }
}
