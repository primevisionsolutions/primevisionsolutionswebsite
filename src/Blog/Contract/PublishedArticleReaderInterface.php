<?php

declare(strict_types=1);

namespace App\Blog\Contract;

use App\Blog\Dto\PublishedArticleLink;

/**
 * Lit les articles publiés et accessibles par leurs identifiants, dans l'ordre demandé.
 */
interface PublishedArticleReaderInterface
{
    /**
     * @param list<int> $ids
     * @return list<PublishedArticleLink>
     */
    public function findPublishedByIds(array $ids, string $locale = 'fr', int $limit = 3): array;
}
