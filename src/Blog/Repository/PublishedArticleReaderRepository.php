<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Contract\PublishedArticleReaderInterface;
use App\Blog\Dto\PublishedArticleLink;
use App\Core\Database\Database;

/**
 * Lit en base les articles publiés dont la date est passée, avec repli sur le titre français.
 */
final class PublishedArticleReaderRepository implements PublishedArticleReaderInterface
{
    private const string FALLBACK_LOCALE = 'fr';

    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * @param list<int> $ids
     * @return list<PublishedArticleLink>
     */
    public function findPublishedByIds(array $ids, string $locale = 'fr', int $limit = 3): array
    {
        $cleanIds = $this->normalizeIds($ids);
        if ($cleanIds === [] || $limit <= 0) {
            return [];
        }

        $rows = $this->fetchRows($cleanIds, $locale);
        $byId = $this->indexByArticleId($rows, $locale);

        return $this->orderLinks($cleanIds, $byId, $limit);
    }

    /**
     * Retourne les slugs des articles publiés dont la date est passée dans la langue demandée (repli français).
     *
     * @return array<string, true>
     */
    public function findPublishedSlugs(string $locale = 'fr'): array
    {
        $rows = $this->database->fetchAll(
            "SELECT DISTINCT a.slug
             FROM article a
             INNER JOIN article_translation t ON t.article_id = a.id
             WHERE a.status = 'published'
               AND a.published_at IS NOT NULL
               AND a.published_at <= UTC_TIMESTAMP()
               AND t.locale IN (:locale, :fallback)
               AND TRIM(t.title) <> ''",
            ['locale' => $locale, 'fallback' => self::FALLBACK_LOCALE],
        );

        $slugs = [];
        foreach ($rows as $row) {
            $slug = (string) ($row['slug'] ?? '');
            if ($slug !== '') {
                $slugs[$slug] = true;
            }
        }

        return $slugs;
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    private function normalizeIds(array $ids): array
    {
        $clean = [];
        foreach ($ids as $id) {
            if ($id > 0 && !in_array($id, $clean, true)) {
                $clean[] = $id;
            }
        }

        return $clean;
    }

    /**
     * @param list<int> $cleanIds
     * @return list<array<string, mixed>>
     */
    private function fetchRows(array $cleanIds, string $locale): array
    {
        $params = ['locale' => $locale, 'fallback' => self::FALLBACK_LOCALE];
        $placeholders = [];
        foreach ($cleanIds as $index => $id) {
            $placeholders[] = ':id_' . $index;
            $params['id_' . $index] = $id;
        }

        return $this->database->fetchAll(
            sprintf(
                "SELECT a.id, a.slug, a.topic, t.locale, t.title
                 FROM article a
                 INNER JOIN article_translation t ON t.article_id = a.id
                 WHERE a.id IN (%s)
                   AND a.status = 'published'
                   AND a.published_at IS NOT NULL
                   AND a.published_at <= UTC_TIMESTAMP()
                   AND t.locale IN (:locale, :fallback)
                   AND TRIM(t.title) <> ''",
                implode(', ', $placeholders),
            ),
            $params,
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, PublishedArticleLink>
     */
    private function indexByArticleId(array $rows, string $locale): array
    {
        $byId = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $rowLocale = (string) ($row['locale'] ?? '');
            if (!isset($byId[$id]) || $rowLocale === $locale) {
                $byId[$id] = new PublishedArticleLink(
                    url: '/blog/' . (string) $row['slug'],
                    topic: (string) ($row['topic'] ?? ''),
                    title: trim((string) ($row['title'] ?? '')),
                );
            }
        }

        return $byId;
    }

    /**
     * @param list<int> $cleanIds
     * @param array<int, PublishedArticleLink> $byId
     * @return list<PublishedArticleLink>
     */
    private function orderLinks(array $cleanIds, array $byId, int $limit): array
    {
        $links = [];
        foreach ($cleanIds as $id) {
            if (!isset($byId[$id])) {
                continue;
            }
            $links[] = $byId[$id];
            if (count($links) >= $limit) {
                break;
            }
        }

        return $links;
    }
}
