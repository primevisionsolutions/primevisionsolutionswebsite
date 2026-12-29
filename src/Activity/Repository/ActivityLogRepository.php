<?php

declare(strict_types=1);

namespace App\Activity\Repository;

use App\Activity\Entity\ActivityLog;
use App\Core\Database\Database;

/**
 * Enregistre et consulte les entrées de la table activity_log.
 */
final class ActivityLogRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function insert(?int $accountId, string $action, string $target, array $context = []): void
    {
        $encoded = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->database->execute(
            'INSERT INTO activity_log (account_id, action, target, context, created_at)
             VALUES (:account_id, :action, :target, :context, UTC_TIMESTAMP())',
            [
                'account_id' => $accountId,
                'action' => $action,
                'target' => $target,
                'context' => $encoded,
            ],
        );
    }

    /**
     * @return list<ActivityLog>
     */
    public function findRecent(int $limit = 50): array
    {
        $safeLimit = max(1, min(200, $limit));
        $rows = $this->database->fetchAll(
            'SELECT id, account_id, action, target, context, created_at
             FROM activity_log ORDER BY created_at DESC, id DESC LIMIT ' . $safeLimit,
        );

        return array_map(fn (array $row): ActivityLog => $this->hydrate($row), $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): ActivityLog
    {
        $decoded = json_decode((string) $row['context'], true);
        /** @var array<string, scalar|null> $context */
        $context = is_array($decoded) ? $decoded : [];

        return new ActivityLog(
            id: (int) $row['id'],
            accountId: $row['account_id'] !== null ? (int) $row['account_id'] : null,
            action: (string) $row['action'],
            target: (string) $row['target'],
            context: $context,
            createdAt: (string) $row['created_at'],
        );
    }
}
