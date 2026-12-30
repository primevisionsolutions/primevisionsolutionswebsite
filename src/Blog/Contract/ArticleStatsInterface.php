<?php

declare(strict_types=1);

namespace App\Blog\Contract;

/**
 * Expose le nombre d'articles réellement en ligne pour le tableau de bord.
 */
interface ArticleStatsInterface
{
    public function countPublished(): int;
}
