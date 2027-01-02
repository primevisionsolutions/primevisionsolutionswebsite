<?php

declare(strict_types=1);

namespace App\Blog\Contract;

/**
 * Expose la liste des articles sélectionnables et la vérification d'existence d'identifiants.
 */
interface ArticleChoiceProviderInterface
{
    /**
     * @return list<array{id: int, title: string}>
     */
    public function listChoices(?int $excludeId = null): array;

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    public function filterExistingIds(array $ids, ?int $excludeId = null, int $limit = 3): array;

    /**
     * Retourne la correspondance slug => id pour les articles existants (publiés ou brouillons).
     *
     * @param list<string> $slugs
     * @return array<string, int>
     */
    public function findIdsBySlugs(array $slugs): array;
}
