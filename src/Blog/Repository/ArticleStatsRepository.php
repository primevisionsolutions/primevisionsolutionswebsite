<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Contract\ArticleStatsInterface;
use App\Core\Database\Database;

/**
 * Fournit les compteurs d'articles en ligne pour l'accueil du tableau de bord.
 */
final class ArticleStatsRepository implements ArticleStatsInterface
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function countPublished(): int
    {
        $row = $this->database->fetchOne(
            "SELECT COUNT(*) AS total
             FROM article
             WHERE status = 'published'
               AND published_at IS NOT NULL
               AND published_at <= UTC_TIMESTAMP()",
        );

        return (int) ($row['total'] ?? 0);
    }
}
