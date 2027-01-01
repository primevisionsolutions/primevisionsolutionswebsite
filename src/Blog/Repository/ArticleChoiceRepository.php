<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Core\Database\Database;

/**
 * Fournit les choix d'articles liés et vérifie l'existence d'identifiants en base.
 */
final class ArticleChoiceRepository implements ArticleChoiceProviderInterface
{
    public function __construct(
        private readonly Database $database,
        private readonly PublishedArticleRepository $published,
    ) {
    }

    /**
     * @param list<string> $slugs
     * @return array<string, int>
     */
    public function findIdsBySlugs(array $slugs): array
    {
        return $this->published->findIdsBySlugs($slugs);
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    public function filterExistingIds(array $ids, ?int $excludeId = null, int $limit = 3): array
    {
        $clean = array_values(array_unique(array_filter(
            $ids,
            static fn (int $id): bool => $id > 0 && ($excludeId === null || $id !== $excludeId),
        )));
        if ($clean === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($clean as $index => $id) {
            $key = 'id_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $rows = $this->database->fetchAll(
            sprintf('SELECT id FROM article WHERE id IN (%s)', implode(', ', $placeholders)),
            $params,
        );
        $existingMap = [];
        foreach ($rows as $row) {
            $existingMap[(int) $row['id']] = true;
        }

        $result = [];
        foreach ($clean as $id) {
            if (isset($existingMap[$id])) {
                $result[] = $id;
            }
            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    public function listChoices(?int $excludeId = null): array
    {
        $sql = 'SELECT a.id, COALESCE(NULLIF(t.title, \'\'), a.slug) AS title
                FROM article a
                LEFT JOIN article_translation t ON t.article_id = a.id AND t.locale = \'fr\'';
        $params = [];
        if ($excludeId !== null) {
            $sql .= ' WHERE a.id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $rows = $this->database->fetchAll($sql . ' ORDER BY title ASC LIMIT 200', $params);

        return array_map(
            static fn (array $r): array => ['id' => (int) $r['id'], 'title' => (string) $r['title']],
            $rows,
        );
    }
}
