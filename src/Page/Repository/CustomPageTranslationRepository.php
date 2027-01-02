<?php

declare(strict_types=1);

namespace App\Page\Repository;

use App\Core\Database\Database;
use App\Page\Entity\CustomPageTranslation;

/**
 * Accède aux traductions multilingues des pages ajoutées en base de données.
 */
final class CustomPageTranslationRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly CustomPageHydrator $hydrator,
    ) {
    }

    public function findTranslation(int $customPageId, string $locale): ?CustomPageTranslation
    {
        $row = $this->database->fetchOne(
            'SELECT custom_page_id, locale, title, summary, body_html, seo_title, created_at, updated_at
             FROM custom_page_translation
             WHERE custom_page_id = :custom_page_id AND locale = :locale
             LIMIT 1',
            ['custom_page_id' => $customPageId, 'locale' => $locale],
        );

        return $row !== null ? $this->hydrator->hydrateTranslation($row) : null;
    }

    /**
     * @return list<string>
     */
    public function findTranslatedLocales(int $customPageId): array
    {
        $rows = $this->database->fetchAll(
            "SELECT locale FROM custom_page_translation
             WHERE custom_page_id = :custom_page_id AND TRIM(title) <> ''",
            ['custom_page_id' => $customPageId],
        );

        return array_map(static fn (array $r): string => (string) $r['locale'], $rows);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function upsertTranslation(int $customPageId, string $locale, array $data): void
    {
        $params = array_merge($data, [
            'custom_page_id' => $customPageId,
            'locale' => $locale,
        ]);

        $this->database->execute(
            'INSERT INTO custom_page_translation (
                custom_page_id, locale, title, summary, body_html, seo_title, created_at, updated_at
             ) VALUES (
                :custom_page_id, :locale, :title, :summary, :body_html, :seo_title, UTC_TIMESTAMP(), UTC_TIMESTAMP()
             )
             ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                summary = VALUES(summary),
                body_html = VALUES(body_html),
                seo_title = VALUES(seo_title),
                updated_at = UTC_TIMESTAMP()',
            $params,
        );
    }
}
