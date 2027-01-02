<?php

declare(strict_types=1);

namespace App\Portfolio\Repository;

use App\Core\Database\Database;
use App\Portfolio\Contract\ProjectStatsInterface;

/**
 * Fournit le compteur de réalisations effectivement en ligne pour l'accueil du tableau de bord.
 */
final class ProjectStatsRepository implements ProjectStatsInterface
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function countPublished(): int
    {
        $row = $this->database->fetchOne(
            "SELECT COUNT(*) AS total
             FROM project
             WHERE status = 'published'
               AND published_at IS NOT NULL
               AND published_at <= UTC_TIMESTAMP()",
        );

        return (int) ($row['total'] ?? 0);
    }
}
