<?php

declare(strict_types=1);

namespace App\Portfolio\Repository;

use App\Core\Database\Database;

/**
 * Lit les réalisations publiées, même à venir, avec repli sur le français.
 */
final class ProjectKnowledgeRepository
{
    private const array COLUMNS = [
        'name', 'title', 'sector', 'summary', 'context_html', 'approach_html',
        'approach_points_json', 'solution_json', 'disclaimer',
    ];

    public function __construct(
        private readonly Database $database,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function findPublished(string $locale): array
    {
        $columns = implode(', ', array_map(
            static fn (string $column): string => "COALESCE(NULLIF(NULLIF(TRIM(tl.$column), ''), '[]'), fr.$column) AS $column",
            self::COLUMNS,
        ));

        return $this->database->fetchAll(
            "SELECT p.slug, p.published_at, $columns
             FROM project p
             INNER JOIN project_translation fr ON fr.project_id = p.id AND fr.locale = 'fr'
             LEFT JOIN project_translation tl ON tl.project_id = p.id AND tl.locale = :locale
             WHERE p.status = 'published' AND p.published_at IS NOT NULL
             ORDER BY p.id",
            ['locale' => $locale],
        );
    }
}
