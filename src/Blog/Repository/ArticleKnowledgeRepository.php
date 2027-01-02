<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Core\Database\Database;

/**
 * Lit les articles publiés, même à venir, avec repli sur le français.
 */
final class ArticleKnowledgeRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function findPublished(string $locale): array
    {
        return $this->database->fetchAll(
            "SELECT a.slug, a.published_at,
                    COALESCE(NULLIF(TRIM(tl.title), ''), fr.title) AS title,
                    COALESCE(NULLIF(TRIM(tl.summary), ''), fr.summary) AS summary,
                    COALESCE(NULLIF(NULLIF(TRIM(tl.body_json), ''), '[]'), fr.body_json) AS body_json
             FROM article a
             INNER JOIN article_translation fr ON fr.article_id = a.id AND fr.locale = 'fr'
             LEFT JOIN article_translation tl ON tl.article_id = a.id AND tl.locale = :locale
             WHERE a.status = 'published' AND a.published_at IS NOT NULL
               AND TRIM(COALESCE(NULLIF(TRIM(tl.title), ''), fr.title)) <> ''
             ORDER BY a.id",
            ['locale' => $locale],
        );
    }
}
