<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Blog\Dto\ArticleInput;
use App\Blog\Entity\Article;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Repository\ArticleTranslationRepository;
use App\Core\Database\Database;
use App\Media\Contract\MediaStorageInterface;
use App\Seo\Contract\RedirectRecorderInterface;

/**
 * Orchestre la création, la mise à jour transactionnelle, les révisions et les redirections d'articles.
 */
final class ArticleManager
{
    private const int MAX_REVISIONS = 20;

    public function __construct(
        private readonly Database $database,
        private readonly ArticleRepository $repository,
        private readonly ArticleChoiceProviderInterface $articleChoices,
        private readonly ArticleTranslationRepository $translations,
        private readonly ArticleBlockCodec $codec,
        private readonly ReadingTime $readingTime,
        private readonly MediaStorageInterface $media,
        private readonly RedirectRecorderInterface $redirects,
        private readonly ActivityLoggerInterface $activity,
        private readonly CurrentAccountInterface $currentAccount,
    ) {
    }

    /**
     * @return array{id: int, toast: string}
     */
    public function create(ArticleInput $input): array
    {
        $blocks = $input->bodyJson !== null ? $this->codec->decodeEditorPayload($input->bodyJson) : [];
        $bodyJson = $this->codec->encode($blocks);
        $readingMinutes = $this->readingTime->fromBlocks($blocks);
        $relatedIds = $this->articleChoices->filterExistingIds($input->relatedArticleIds);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);

        $articleId = (int) $this->database->transaction(function () use ($input, $bodyJson, $readingMinutes, $relatedIds, $isOnlineNow): int {
            $id = $this->repository->insert([
                'slug' => $input->slug,
                'topic' => $input->topic->value,
                'status' => $input->status->value,
                'published_at' => $input->publishedAtUtc,
                'cover_media_id' => $input->coverMediaId,
                'service_code' => $input->serviceCode,
                'author_id' => $input->authorId,
                'related_article_ids' => $this->encodeIds($relatedIds),
                'is_indexable' => $input->isIndexable ? 1 : 0,
                'ever_published' => $isOnlineNow ? 1 : 0,
                'reading_minutes' => $readingMinutes,
            ]);
            $this->saveTranslationAndRevision($id, 'fr', $input, $bodyJson);
            $this->syncCoverAlt($input->coverMediaId, 'fr', $input->coverAlt);
            $this->redirects->removeFromPath('/blog/' . $input->slug);

            return $id;
        });

        $this->activity->log('article.create', (string) $articleId, ['status' => $input->status->value]);

        return [
            'id' => $articleId,
            'toast' => $this->resolveCreateToast($input, $isOnlineNow),
        ];
    }

    public function update(Article $existing, ArticleInput $input): string
    {
        $previousTranslation = $this->translations->findTranslation($existing->id, $input->locale);
        $bodyJson = $this->resolveBodyJson($input->bodyJson, $previousTranslation !== null ? $previousTranslation->bodyJson : '[]');
        $blocks = $this->codec->decodeStored($bodyJson);
        $readingMinutes = $this->readingTime->fromBlocks($blocks);
        $wasOnlineBefore = $existing->status->isOnline($existing->publishedAt);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);

        $this->database->transaction(function () use ($existing, $input, $bodyJson, $readingMinutes, $wasOnlineBefore, $isOnlineNow): void {
            if ($input->locale === 'fr') {
                $this->updateFrenchCommon($existing, $input, $readingMinutes, $wasOnlineBefore, $isOnlineNow);
            } elseif (!$this->repository->bumpVersion($existing->id, $input->version)) {
                throw new ArticleConflictException('Version obsolète.');
            }
            $this->saveTranslationAndRevision($existing->id, $input->locale, $input, $bodyJson);
            $this->syncCoverAlt($input->coverMediaId, $input->locale, $input->coverAlt);
        });

        $this->activity->log('article.update', (string) $existing->id, [
            'locale' => $input->locale,
            'action' => $input->action,
        ]);

        return $this->resolveUpdateToast($input, $wasOnlineBefore, $isOnlineNow);
    }

    public function delete(Article $article): void
    {
        $this->repository->delete($article->id);
        $this->activity->log('article.delete', (string) $article->id);
    }

    private function updateFrenchCommon(
        Article $existing,
        ArticleInput $input,
        int $readingMinutes,
        bool $wasOnlineBefore,
        bool $isOnlineNow,
    ): void {
        $hasBeenOnline = $existing->everPublished || $wasOnlineBefore;
        $relatedIds = $this->articleChoices->filterExistingIds($input->relatedArticleIds, $existing->id);
        $updated = $this->repository->updateWithVersion($existing->id, $input->version, [
            'slug' => $input->slug,
            'topic' => $input->topic->value,
            'status' => $input->status->value,
            'published_at' => $input->publishedAtUtc,
            'cover_media_id' => $input->coverMediaId,
            'service_code' => $input->serviceCode,
            'author_id' => $input->authorId,
            'related_article_ids' => $this->encodeIds($relatedIds),
            'is_indexable' => $input->isIndexable ? 1 : 0,
            'ever_published' => ($hasBeenOnline || $isOnlineNow) ? 1 : 0,
            'reading_minutes' => $readingMinutes,
        ]);

        if (!$updated) {
            throw new ArticleConflictException('Version obsolète.');
        }

        $this->redirects->removeFromPath('/blog/' . $input->slug);
        if ($hasBeenOnline && $existing->slug !== $input->slug) {
            $this->redirects->record('/blog/' . $existing->slug, '/blog/' . $input->slug);
        }
    }

    private function resolveCreateToast(ArticleInput $input, bool $isOnlineNow): string
    {
        if ($input->action !== 'publish') {
            return 'saved';
        }

        return $isOnlineNow ? 'online' : 'scheduled';
    }

    private function resolveUpdateToast(ArticleInput $input, bool $wasOnlineBefore, bool $isOnlineNow): string
    {
        if ($input->action === 'unpublish') {
            return $wasOnlineBefore ? 'offline' : 'saved';
        }
        if ($input->action === 'publish') {
            if (!$isOnlineNow) {
                return 'scheduled';
            }

            return $wasOnlineBefore ? 'saved' : 'online';
        }

        return 'saved';
    }

    private function resolveBodyJson(?string $submittedJson, string $fallbackJson): string
    {
        if ($submittedJson === null) {
            return $fallbackJson;
        }

        return $this->codec->encode($this->codec->decodeEditorPayload($submittedJson));
    }

    private function saveTranslationAndRevision(int $articleId, string $locale, ArticleInput $input, string $bodyJson): void
    {
        $seoTitle = $input->seoTitle !== '' ? $input->seoTitle : null;
        $this->translations->upsertTranslation($articleId, $locale, $input->title, $input->summary, $bodyJson, $seoTitle);
        $this->translations->insertRevision($articleId, $locale, $input->title, $input->summary, $bodyJson, $this->currentAccount->id());
        $this->translations->pruneRevisions($articleId, $locale, self::MAX_REVISIONS);
    }

    private function syncCoverAlt(?int $mediaId, string $locale, string $alt): void
    {
        if ($mediaId === null) {
            return;
        }
        $this->media->saveAlt($mediaId, $locale, $alt);
    }

    /**
     * @param list<int> $ids
     */
    private function encodeIds(array $ids): string
    {
        return (string) json_encode($ids, JSON_THROW_ON_ERROR);
    }
}
