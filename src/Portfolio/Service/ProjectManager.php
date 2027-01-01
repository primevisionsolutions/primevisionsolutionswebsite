<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Database\Database;
use App\Core\Security\HtmlSanitizer;
use App\Media\Contract\MediaStorageInterface;
use App\Portfolio\Dto\ProjectInput;
use App\Portfolio\Entity\Project;
use App\Portfolio\Repository\ProjectRepository;
use App\Portfolio\Repository\ProjectTranslationRepository;
use App\Seo\Contract\RedirectRecorderInterface;

/**
 * Orchestre la création, la mise à jour transactionnelle et les redirections des réalisations.
 */
final class ProjectManager
{
    public function __construct(
        private readonly Database $database,
        private readonly ProjectRepository $repository,
        private readonly ProjectTranslationRepository $translations,
        private readonly ArticleChoiceProviderInterface $articleChoices,
        private readonly HtmlSanitizer $sanitizer,
        private readonly TokenValidatorInterface $tokenValidator,
        private readonly MediaStorageInterface $media,
        private readonly RedirectRecorderInterface $redirects,
        private readonly ActivityLoggerInterface $activity,
    ) {
    }

    /**
     * @return array{id: int, toast: string}
     */
    public function create(ProjectInput $input): array
    {
        $contextHtml = $this->sanitizeAndValidate($input->contextHtml ?? '');
        $approachHtml = $this->sanitizeAndValidate($input->approachHtml ?? '');
        $this->assertAllTokens($input);
        $relatedArticles = $this->articleChoices->filterExistingIds($input->relatedArticleIds);
        $relatedProjects = $this->repository->filterExistingIds($input->relatedProjectIds);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);

        $projectId = (int) $this->database->transaction(function () use (
            $input, $contextHtml, $approachHtml, $relatedArticles, $relatedProjects, $isOnlineNow,
        ): int {
            $id = $this->repository->insert($this->commonDbPayload(
                $input, $relatedArticles, $relatedProjects, $isOnlineNow,
            ));
            $this->saveTranslation($id, 'fr', $input, $contextHtml, $approachHtml);
            $this->syncCoverAlt($input->coverMediaId, 'fr', $input->coverAlt);
            $this->syncGalleryAlts($input->galleryIds, 'fr', $input->galleryAlts);
            $this->redirects->removeFromPath('/realisations/' . $input->slug);

            return $id;
        });

        $this->activity->log('project.create', (string) $projectId, ['status' => $input->status->value]);

        return [
            'id' => $projectId,
            'toast' => $input->action !== 'publish' ? 'saved' : ($isOnlineNow ? 'online' : 'scheduled'),
        ];
    }

    public function update(Project $existing, ProjectInput $input): string
    {
        $previous = $this->translations->findTranslation($existing->id, $input->locale);
        $contextHtml = $input->contextHtml !== null
            ? $this->sanitizeAndValidate($input->contextHtml)
            : ($previous !== null ? $previous->contextHtml : '');
        $approachHtml = $input->approachHtml !== null
            ? $this->sanitizeAndValidate($input->approachHtml)
            : ($previous !== null ? $previous->approachHtml : '');
        $this->assertAllTokens($input);

        $wasOnlineBefore = $existing->status->isOnline($existing->publishedAt);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);
        $galleryIds = $input->locale === 'fr' ? $input->galleryIds : $existing->galleryIds;

        $this->database->transaction(function () use (
            $existing, $input, $contextHtml, $approachHtml, $wasOnlineBefore, $isOnlineNow, $galleryIds,
        ): void {
            if ($input->locale === 'fr') {
                $this->updateFrenchCommon($existing, $input, $wasOnlineBefore, $isOnlineNow);
            } elseif (!$this->repository->bumpVersion($existing->id, $input->version)) {
                throw new ProjectConflictException('Version obsolète.');
            }
            $this->saveTranslation($existing->id, $input->locale, $input, $contextHtml, $approachHtml);
            $this->syncCoverAlt($input->coverMediaId, $input->locale, $input->coverAlt);
            $this->syncGalleryAlts($galleryIds, $input->locale, $input->galleryAlts);
        });

        $this->activity->log('project.update', (string) $existing->id, [
            'locale' => $input->locale,
            'action' => $input->action,
        ]);

        return $this->resolveUpdateToast($input, $wasOnlineBefore, $isOnlineNow);
    }

    public function delete(Project $project): void
    {
        $this->repository->delete($project->id);
        $this->activity->log('project.delete', (string) $project->id);
    }

    private function updateFrenchCommon(
        Project $existing,
        ProjectInput $input,
        bool $wasOnlineBefore,
        bool $isOnlineNow,
    ): void {
        $hasBeenOnline = $existing->everPublished || $wasOnlineBefore;
        $relatedArticles = $this->articleChoices->filterExistingIds($input->relatedArticleIds);
        $relatedProjects = $this->repository->filterExistingIds($input->relatedProjectIds, $existing->id);
        $updated = $this->repository->updateWithVersion(
            $existing->id,
            $input->version,
            $this->commonDbPayload($input, $relatedArticles, $relatedProjects, $hasBeenOnline || $isOnlineNow),
        );
        if (!$updated) {
            throw new ProjectConflictException('Version obsolète.');
        }

        $this->redirects->removeFromPath('/realisations/' . $input->slug);
        if ($hasBeenOnline && $existing->slug !== $input->slug) {
            $this->redirects->record('/realisations/' . $existing->slug, '/realisations/' . $input->slug);
        }
    }

    /**
     * @param list<int> $relatedArticles
     * @param list<int> $relatedProjects
     * @return array<string, mixed>
     */
    private function commonDbPayload(
        ProjectInput $input,
        array $relatedArticles,
        array $relatedProjects,
        bool $everPublished,
    ): array {
        return [
            'slug' => $input->slug,
            'kind' => $input->kind->value,
            'service_code' => $input->serviceCode,
            'year' => $input->year,
            'position' => $input->position,
            'status' => $input->status->value,
            'published_at' => $input->publishedAtUtc,
            'cover_media_id' => $input->coverMediaId,
            'gallery_json' => $this->encodeJson($input->galleryIds),
            'demo_key' => $input->demoKey !== '' ? $input->demoKey : null,
            'technologies_json' => $this->encodeJson($input->technologies),
            'related_article_ids' => $this->encodeJson($relatedArticles),
            'related_project_ids' => $this->encodeJson($relatedProjects),
            'is_indexable' => $input->isIndexable ? 1 : 0,
            'ever_published' => $everPublished ? 1 : 0,
        ];
    }

    private function saveTranslation(
        int $projectId,
        string $locale,
        ProjectInput $input,
        string $contextHtml,
        string $approachHtml,
    ): void {
        $this->translations->upsertTranslation($projectId, $locale, [
            'name' => $input->name,
            'title' => $input->title !== '' ? $input->title : $input->name,
            'sector' => $input->sector,
            'duration' => $input->duration !== '' ? $input->duration : null,
            'summary' => $input->summary,
            'card_text' => $input->cardText,
            'context_html' => $contextHtml,
            'approach_html' => $approachHtml,
            'approach_points_json' => $this->encodeJson($input->approachPoints),
            'solution_json' => $this->encodeJson($input->solution),
            'contents_json' => $this->encodeJson($input->contents),
            'disclaimer' => $input->disclaimer !== '' ? $input->disclaimer : null,
            'seo_title' => $input->seoTitle !== '' ? $input->seoTitle : null,
        ]);
    }

    private function sanitizeAndValidate(string $html): string
    {
        $clean = $this->sanitizer->sanitize($html);
        $this->tokenValidator->assertKnownTokens($clean);

        return $clean;
    }

    private function assertAllTokens(ProjectInput $input): void
    {
        foreach ([$input->name, $input->title, $input->sector, $input->duration, $input->summary, $input->cardText, $input->seoTitle, $input->disclaimer] as $text) {
            $this->tokenValidator->assertKnownTokens($text);
        }
        foreach ($input->approachPoints as $point) {
            $this->tokenValidator->assertKnownTokens($point);
        }
        foreach ($input->solution as $item) {
            $this->tokenValidator->assertKnownTokens($item['title'] . ' ' . $item['text']);
        }
        foreach ($input->contents as $content) {
            $this->tokenValidator->assertKnownTokens($content);
        }
    }

    private function syncCoverAlt(?int $mediaId, string $locale, string $alt): void
    {
        if ($mediaId === null) {
            return;
        }
        $this->media->saveAlt($mediaId, $locale, $alt);
    }

    /**
     * @param list<int> $galleryIds
     * @param array<int, string> $galleryAlts
     */
    private function syncGalleryAlts(array $galleryIds, string $locale, array $galleryAlts): void
    {
        foreach ($galleryIds as $mediaId) {
            $this->media->saveAlt($mediaId, $locale, $galleryAlts[$mediaId] ?? '');
        }
    }

    private function resolveUpdateToast(ProjectInput $input, bool $wasOnlineBefore, bool $isOnlineNow): string
    {
        if ($input->action === 'unpublish') {
            return $wasOnlineBefore ? 'offline' : 'saved';
        }
        if ($input->action === 'publish') {
            return !$isOnlineNow ? 'scheduled' : ($wasOnlineBefore ? 'saved' : 'online');
        }

        return 'saved';
    }

    private function encodeJson(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
