<?php

declare(strict_types=1);

namespace App\Page\Repository;

use App\Core\Database\Database;

/**
 * Lit les pages ajoutées publiées, même à venir, avec repli sur le français.
 */
final class CustomPageKnowledgeRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function findPublished(string $locale): array
    {
        return $this->database->fetchAll(
            "SELECT p.slug, p.published_at,
                    COALESCE(NULLIF(TRIM(tl.title), ''), fr.title) AS title,
                    COALESCE(NULLIF(TRIM(tl.summary), ''), fr.summary) AS summary,
                    COALESCE(NULLIF(TRIM(tl.body_html), ''), fr.body_html) AS body_html
             FROM custom_page p
             INNER JOIN custom_page_translation fr ON fr.custom_page_id = p.id AND fr.locale = 'fr'
             LEFT JOIN custom_page_translation tl ON tl.custom_page_id = p.id AND tl.locale = :locale
             WHERE p.status = 'published' AND p.published_at IS NOT NULL
             ORDER BY p.id",
            ['locale' => $locale],
        );
    }
}
