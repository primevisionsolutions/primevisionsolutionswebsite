<?php

declare(strict_types=1);

namespace App\Activity\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Activity\Repository\ActivityLogRepository;

/**
 * Inscrit les actions sans donnée personnelle dans activity_log (account_id à NULL avant le prompt 02).
 */
final class ActivityLogger implements ActivityLoggerInterface
{
    public function __construct(
        private readonly ActivityLogRepository $repository,
    ) {
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function log(string $action, string $target, array $context = []): void
    {
        $this->repository->insert(
            accountId: null,
            action: $action,
            target: $target,
            context: $context,
        );
    }
}
