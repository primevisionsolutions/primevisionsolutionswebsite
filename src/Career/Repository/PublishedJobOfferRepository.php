<?php

declare(strict_types=1);

namespace App\Career\Repository;

use App\Core\Database\Database;

/**
 * Lit les offres d'emploi publiées et visibles sur le site public, avec repli français champ par champ.
 */
final class PublishedJobOfferRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * Retourne les offres publiées dont la date est passée, triées à la une puis plus récentes.
     *
     * @return list<array<string, mixed>>
     */
    public function findOnline(string $locale): array
    {
        return $this->database->fetchAll(
            "SELECT o.id, o.slug, o.reference, o.skills, o.is_featured, o.published_at,
                    COALESCE(NULLIF(TRIM(tl.title), ''), fr.title) AS title,
                    COALESCE(NULLIF(TRIM(tl.department), ''), fr.department) AS department,
                    COALESCE(NULLIF(TRIM(tl.contract_type), ''), fr.contract_type) AS contract_type,
                    COALESCE(NULLIF(TRIM(tl.location), ''), fr.location) AS location,
                    COALESCE(NULLIF(TRIM(tl.remote_policy), ''), fr.remote_policy) AS remote_policy,
                    COALESCE(NULLIF(TRIM(tl.work_hours), ''), fr.work_hours) AS work_hours,
                    COALESCE(NULLIF(TRIM(tl.salary), ''), fr.salary) AS salary,
                    COALESCE(NULLIF(TRIM(tl.experience), ''), fr.experience) AS experience,
                    COALESCE(NULLIF(TRIM(tl.summary), ''), fr.summary) AS summary,
                    COALESCE(NULLIF(TRIM(tl.seo_title), ''), fr.seo_title) AS seo_title
             FROM job_offer o
             INNER JOIN job_offer_translation fr
                ON fr.job_offer_id = o.id AND fr.locale = 'fr'
             LEFT JOIN job_offer_translation tl
                ON tl.job_offer_id = o.id AND tl.locale = :locale
             WHERE o.status = 'published'
               AND o.published_at IS NOT NULL
               AND o.published_at <= UTC_TIMESTAMP()
             ORDER BY o.is_featured DESC, o.published_at DESC, o.id ASC",
            ['locale' => $locale],
        );
    }
}
