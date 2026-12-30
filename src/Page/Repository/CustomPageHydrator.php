<?php

declare(strict_types=1);

namespace App\Page\Repository;

use App\Page\Entity\CustomPage;
use App\Page\Entity\CustomPageTranslation;
use App\Shared\Enum\PublicationStatus;

/**
 * Transforme les lignes SQL en entités CustomPage et CustomPageTranslation typées.
 */
final class CustomPageHydrator
{
    /**
     * @param array<string, mixed> $row
     */
    public function hydratePage(array $row): CustomPage
    {
        return new CustomPage(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            status: PublicationStatus::tryFrom((string) ($row['status'] ?? '')) ?? PublicationStatus::Draft,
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
    public function hydrateTranslation(array $row): CustomPageTranslation
    {
        return new CustomPageTranslation(
            customPageId: (int) $row['custom_page_id'],
            locale: (string) $row['locale'],
            title: (string) ($row['title'] ?? ''),
            summary: (string) ($row['summary'] ?? ''),
            bodyHtml: (string) ($row['body_html'] ?? ''),
            seoTitle: $row['seo_title'] !== null ? (string) $row['seo_title'] : null,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
