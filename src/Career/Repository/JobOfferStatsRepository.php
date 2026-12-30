<?php

declare(strict_types=1);

namespace App\Career\Repository;

use App\Career\Contract\JobOfferStatsInterface;
use App\Core\Database\Database;

/**
 * Fournit le compteur d'offres d'emploi effectivement ouvertes pour l'accueil du tableau de bord.
 */
final class JobOfferStatsRepository implements JobOfferStatsInterface
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function countPublished(): int
    {
        $row = $this->database->fetchOne(
            "SELECT COUNT(*) AS total
             FROM job_offer
             WHERE status = 'published'
               AND published_at IS NOT NULL
               AND published_at <= UTC_TIMESTAMP()",
        );

        return (int) ($row['total'] ?? 0);
    }
}
