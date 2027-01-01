<?php

declare(strict_types=1);

namespace App\Career\Repository;

use App\Core\Database\Database;

/**
 * Lit les offres d'emploi publiées, même à venir, avec repli sur le français.
 */
final class JobOfferKnowledgeRepository
{
    private const array COLUMNS = [
        'title', 'contract_type', 'location', 'remote_policy', 'salary', 'summary',
        'description_html', 'missions_json', 'profile_json', 'benefits_json',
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
            "SELECT o.slug, o.published_at, $columns
             FROM job_offer o
             INNER JOIN job_offer_translation fr ON fr.job_offer_id = o.id AND fr.locale = 'fr'
             LEFT JOIN job_offer_translation tl ON tl.job_offer_id = o.id AND tl.locale = :locale
             WHERE o.status = 'published' AND o.published_at IS NOT NULL
             ORDER BY o.id",
            ['locale' => $locale],
        );
    }
}
