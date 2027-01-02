<?php

declare(strict_types=1);

namespace App\Career\Repository;

use App\Career\Entity\JobOffer;
use App\Career\Entity\JobOfferTranslation;
use App\Career\Enum\JobOfferStatus;

/**
 * Transforme les lignes SQL en entités JobOffer et JobOfferTranslation typées.
 */
final class JobOfferHydrator
{
    /**
     * @param array<string, mixed> $row
     */
    public function hydrateOffer(array $row): JobOffer
    {
        return new JobOffer(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            reference: (string) ($row['reference'] ?? ''),
            skills: (string) ($row['skills'] ?? ''),
            isFeatured: (int) ($row['is_featured'] ?? 0) === 1,
            status: JobOfferStatus::tryFrom((string) ($row['status'] ?? '')) ?? JobOfferStatus::Draft,
            publishedAt: $row['published_at'] !== null ? (string) $row['published_at'] : null,
            isIndexable: (int) ($row['is_indexable'] ?? 1) === 1,
            everPublished: (int) ($row['ever_published'] ?? 0) === 1,
            version: (int) ($row['version'] ?? 1),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    public function hydrateTranslation(array $row): JobOfferTranslation
    {
        return new JobOfferTranslation(
            jobOfferId: (int) $row['job_offer_id'],
            locale: (string) $row['locale'],
            title: (string) ($row['title'] ?? ''),
            department: (string) ($row['department'] ?? ''),
            contractType: (string) ($row['contract_type'] ?? ''),
            location: (string) ($row['location'] ?? ''),
            remotePolicy: (string) ($row['remote_policy'] ?? ''),
            workHours: (string) ($row['work_hours'] ?? ''),
            salary: (string) ($row['salary'] ?? ''),
            experience: (string) ($row['experience'] ?? ''),
            skills: (string) ($row['skills'] ?? ''),
            summary: (string) ($row['summary'] ?? ''),
            descriptionHtml: (string) ($row['description_html'] ?? ''),
            missions: $this->decodeStrings((string) ($row['missions_json'] ?? '[]')),
            profile: $this->decodeStrings((string) ($row['profile_json'] ?? '[]')),
            benefits: $this->decodeStrings((string) ($row['benefits_json'] ?? '[]')),
            seoTitle: $row['seo_title'] !== null ? (string) $row['seo_title'] : null,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * @return list<string>
     */
    private function decodeStrings(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $items = [];
        foreach ($decoded as $value) {
            if (is_string($value) && trim($value) !== '') {
                $items[] = $value;
            }
        }

        return $items;
    }
}
