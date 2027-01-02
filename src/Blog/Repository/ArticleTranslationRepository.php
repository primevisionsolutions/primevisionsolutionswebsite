<?php

declare(strict_types=1);

namespace App\Blog\Repository;

use App\Blog\Entity\ArticleTranslation;
use App\Core\Database\Database;

/**
 * Accède aux traductions et à l'historique des révisions d'un article.
 */
final class ArticleTranslationRepository
{
    public function __construct(
        private readonly Database $database,
        private readonly ArticleHydrator $hydrator,
    ) {
    }

    public function findTranslation(int $articleId, string $locale): ?ArticleTranslation
    {
        $row = $this->database->fetchOne(
            'SELECT article_id, locale, title, summary, body_json, seo_title, created_at, updated_at
             FROM article_translation
             WHERE article_id = :article_id AND locale = :locale
             LIMIT 1',
            ['article_id' => $articleId, 'locale' => $locale],
        );

        return $row !== null ? $this->hydrator->hydrateTranslation($row) : null;
    }

    /**
     * @return list<string>
     */
    public function findTranslatedLocales(int $articleId): array
    {
        $rows = $this->database->fetchAll(
            'SELECT locale FROM article_translation WHERE article_id = :article_id AND title <> \'\'',
            ['article_id' => $articleId],
        );

        return array_map(static fn (array $r): string => (string) $r['locale'], $rows);
    }

    public function upsertTranslation(
        int $articleId,
        string $locale,
        string $title,
        string $summary,
        string $bodyJson,
        ?string $seoTitle,
    ): void {
        $this->database->execute(
            'INSERT INTO article_translation (article_id, locale, title, summary, body_json, seo_title, created_at, updated_at)
             VALUES (:article_id, :locale, :title, :summary, :body_json, :seo_title, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                summary = VALUES(summary),
                body_json = VALUES(body_json),
                seo_title = VALUES(seo_title),
                updated_at = UTC_TIMESTAMP()',
            [
                'article_id' => $articleId,
                'locale' => $locale,
                'title' => $title,
                'summary' => $summary,
                'body_json' => $bodyJson,
                'seo_title' => $seoTitle,
            ],
        );
    }

    public function hasRevisions(int $articleId): bool
    {
        return $this->database->fetchOne(
            'SELECT 1 FROM article_revision WHERE article_id = :article_id LIMIT 1',
            ['article_id' => $articleId],
        ) !== null;
    }

    public function insertRevision(
        int $articleId,
        string $locale,
        string $title,
        string $summary,
        string $bodyJson,
        ?int $authorAccountId,
    ): void {
        $this->database->execute(
            'INSERT INTO article_revision (article_id, locale, title, summary, body_json, author_account_id, created_at)
             VALUES (:article_id, :locale, :title, :summary, :body_json, :author_account_id, UTC_TIMESTAMP())',
            [
                'article_id' => $articleId,
                'locale' => $locale,
                'title' => $title,
                'summary' => $summary,
                'body_json' => $bodyJson,
                'author_account_id' => $authorAccountId,
            ],
        );
    }

    public function pruneRevisions(int $articleId, string $locale, int $keep = 20): void
    {
        $rows = $this->database->fetchAll(
            'SELECT id FROM article_revision
             WHERE article_id = :article_id AND locale = :locale
             ORDER BY id DESC
             LIMIT ' . $keep,
            ['article_id' => $articleId, 'locale' => $locale],
        );
        if ($rows === [] || count($rows) < $keep) {
            return;
        }

        $minKeepId = (int) $rows[count($rows) - 1]['id'];
        $this->database->execute(
            'DELETE FROM article_revision
             WHERE article_id = :article_id AND locale = :locale AND id < :min_id',
            ['article_id' => $articleId, 'locale' => $locale, 'min_id' => $minKeepId],
        );
    }
}
