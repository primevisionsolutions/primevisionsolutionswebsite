<?php

declare(strict_types=1);

namespace App\Career\Repository;

use App\Career\Entity\JobOfferTranslation;
use App\Core\Database\Database;

/**
 * Accède aux traductions multilingues des offres d'emploi en base de données.
 */
final class JobOfferTranslationRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly JobOfferHydrator $hydrator,
    ) {
    }

    public function findTranslation(int $jobOfferId, string $locale): ?JobOfferTranslation
    {
        $row = $this->database->fetchOne(
            'SELECT job_offer_id, locale, title, department, contract_type, location,
                    remote_policy, work_hours, salary, experience, skills, summary, description_html,
                    missions_json, profile_json, benefits_json, seo_title, created_at, updated_at
             FROM job_offer_translation
             WHERE job_offer_id = :job_offer_id AND locale = :locale
             LIMIT 1',
            ['job_offer_id' => $jobOfferId, 'locale' => $locale],
        );

        return $row !== null ? $this->hydrator->hydrateTranslation($row) : null;
    }

    /**
     * @return list<string>
     */
    public function findTranslatedLocales(int $jobOfferId): array
    {
        $rows = $this->database->fetchAll(
            "SELECT locale FROM job_offer_translation
             WHERE job_offer_id = :job_offer_id AND TRIM(title) <> ''",
            ['job_offer_id' => $jobOfferId],
        );

        return array_map(static fn (array $r): string => (string) $r['locale'], $rows);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function upsertTranslation(int $jobOfferId, string $locale, array $data): void
    {
        $params = array_merge($data, [
            'job_offer_id' => $jobOfferId,
            'locale' => $locale,
        ]);

        $this->database->execute(
            'INSERT INTO job_offer_translation (
                job_offer_id, locale, title, department, contract_type, location,
                remote_policy, work_hours, salary, experience, skills, summary, description_html,
                missions_json, profile_json, benefits_json, seo_title, created_at, updated_at
             ) VALUES (
                :job_offer_id, :locale, :title, :department, :contract_type, :location,
                :remote_policy, :work_hours, :salary, :experience, :skills, :summary, :description_html,
                :missions_json, :profile_json, :benefits_json, :seo_title, UTC_TIMESTAMP(), UTC_TIMESTAMP()
             )
             ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                department = VALUES(department),
                contract_type = VALUES(contract_type),
                location = VALUES(location),
                remote_policy = VALUES(remote_policy),
                work_hours = VALUES(work_hours),
                salary = VALUES(salary),
                experience = VALUES(experience),
                skills = VALUES(skills),
                summary = VALUES(summary),
                description_html = VALUES(description_html),
                missions_json = VALUES(missions_json),
                profile_json = VALUES(profile_json),
                benefits_json = VALUES(benefits_json),
                seo_title = VALUES(seo_title),
                updated_at = UTC_TIMESTAMP()',
            $params,
        );
    }

    public function updateSkillsIfEmpty(int $jobOfferId, string $locale, string $skills): bool
    {
        $affected = $this->database->execute(
            "UPDATE job_offer_translation
             SET skills = :skills, updated_at = UTC_TIMESTAMP()
             WHERE job_offer_id = :job_offer_id AND locale = :locale AND TRIM(skills) = ''",
            ['job_offer_id' => $jobOfferId, 'locale' => $locale, 'skills' => $skills],
        );

        return $affected === 1;
    }
}
