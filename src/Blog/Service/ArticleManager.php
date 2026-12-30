<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Dto\ArticleInput;
use App\Blog\Entity\Article;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Repository\ArticleTranslationRepository;
use App\Media\Contract\MediaStorageInterface;
use App\Seo\Contract\RedirectRecorderInterface;
use App\Shared\Enum\PublicationStatus;

/**
 * Orchestre la création, la mise à jour versionnée, les révisions et les redirections d'articles.
 */
final class ArticleManager
{
    private const int MAX_REVISIONS = 20;

    public function __construct(
        private readonly ArticleRepository $repository,
        private readonly ArticleTranslationRepository $translations,
        private readonly ArticleBlockCodec $codec,
        private readonly ReadingTime $readingTime,
        private readonly MediaStorageInterface $media,
        private readonly RedirectRecorderInterface $redirects,
        private readonly ActivityLoggerInterface $activity,
        private readonly CurrentAccountInterface $currentAccount,
    ) {
    }

    public function create(ArticleInput $input): int
    {
        $blocks = $input->bodyJson !== null ? $this->codec->decodeEditorPayload($input->bodyJson) : [];
        $bodyJson = $this->codec->encode($blocks);
        $readingMinutes = $this->readingTime->fromBlocks($blocks);
        $everPublished = $input->status === PublicationStatus::Published;

        $articleId = $this->repository->insert([
            'slug' => $input->slug,
            'topic' => $input->topic->value,
            'status' => $input->status->value,
            'published_at' => $input->publishedAtUtc,
            'cover_media_id' => $input->coverMediaId,
            'service_code' => $input->serviceCode,
            'author_id' => $input->authorId,
            'related_article_ids' => $this->encodeIds($input->relatedArticleIds),
            'is_indexable' => $input->isIndexable ? 1 : 0,
            'ever_published' => $everPublished ? 1 : 0,
            'reading_minutes' => $readingMinutes,
        ]);

        $this->saveTranslationAndRevision($articleId, 'fr', $input, $bodyJson);
        $this->syncCoverAlt($input->coverMediaId, 'fr', $input->coverAlt);
        $this->activity->log('article.create', (string) $articleId, ['status' => $input->status->value]);

        return $articleId;
    }

    public function update(Article $existing, ArticleInput $input): void
    {
        $previousTranslation = $this->translations->findTranslation($existing->id, $input->locale);
        $bodyJson = $this->resolveBodyJson($input->bodyJson, $previousTranslation?->bodyJson ?? '[]');
        $blocks = $this->codec->decodeStored($bodyJson);

        if ($input->locale === 'fr') {
            $this->updateFrenchCommon($existing, $input, $this->readingTime->fromBlocks($blocks));
        } else {
            if (!$this->repository->bumpVersion($existing->id, $input->version)) {
                throw new ArticleConflictException('Version obsolète.');
            }
        }

        $this->saveTranslationAndRevision($existing->id, $input->locale, $input, $bodyJson);
        $this->syncCoverAlt($input->coverMediaId, $input->locale, $input->coverAlt);

        $this->activity->log('article.update', (string) $existing->id, [
            'locale' => $input->locale,
            'action' => $input->action,
        ]);
    }

    public function delete(Article $article): void
    {
        $this->repository->delete($article->id);
        $this->activity->log('article.delete', (string) $article->id);
    }

    private function updateFrenchCommon(Article $existing, ArticleInput $input, int $readingMinutes): void
    {
        $everPublished = $existing->everPublished || $input->status === PublicationStatus::Published;
        $updated = $this->repository->updateWithVersion($existing->id, $input->version, [
            'slug' => $input->slug,
            'topic' => $input->topic->value,
            'status' => $input->status->value,
            'published_at' => $input->publishedAtUtc,
            'cover_media_id' => $input->coverMediaId,
            'service_code' => $input->serviceCode,
            'author_id' => $input->authorId,
            'related_article_ids' => $this->encodeIds($input->relatedArticleIds),
            'is_indexable' => $input->isIndexable ? 1 : 0,
            'ever_published' => $everPublished ? 1 : 0,
            'reading_minutes' => $readingMinutes,
        ]);

        if (!$updated) {
            throw new ArticleConflictException('Version obsolète.');
        }

        if ($existing->everPublished && $existing->slug !== $input->slug) {
            $this->redirects->record('/blog/' . $existing->slug, '/blog/' . $input->slug);
        }
    }

    private function resolveBodyJson(?string $submittedJson, string $fallbackJson): string
    {
        if ($submittedJson === null) {
            return $fallbackJson;
        }

        $blocks = $this->codec->decodeEditorPayload($submittedJson);

        return $this->codec->encode($blocks);
    }

    private function saveTranslationAndRevision(int $articleId, string $locale, ArticleInput $input, string $bodyJson): void
    {
        $seoTitle = $input->seoTitle !== '' ? $input->seoTitle : null;
        $this->translations->upsertTranslation($articleId, $locale, $input->title, $input->summary, $bodyJson, $seoTitle);
        $this->translations->insertRevision(
            $articleId,
            $locale,
            $input->title,
            $input->summary,
            $bodyJson,
            $this->currentAccount->id(),
        );
        $this->translations->pruneRevisions($articleId, self::MAX_REVISIONS);
    }

    private function syncCoverAlt(?int $mediaId, string $locale, string $alt): void
    {
        if ($mediaId === null || $alt === '') {
            return;
        }
        $this->media->saveAlt($mediaId, $locale, $alt);
    }

    /**
     * @param list<int> $ids
     */
    private function encodeIds(array $ids): string
    {
        return (string) json_encode(array_values($ids), JSON_THROW_ON_ERROR);
    }
}
