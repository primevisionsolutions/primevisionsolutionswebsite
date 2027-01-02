<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Database\Database;
use App\Core\Security\HtmlSanitizer;
use App\Page\Dto\CustomPageInput;
use App\Page\Entity\CustomPage;
use App\Page\Repository\CustomPageRepository;
use App\Page\Repository\CustomPageTranslationRepository;
use App\Seo\Contract\RedirectRecorderInterface;

/**
 * Orchestre la création, la mise à jour transactionnelle et les redirections des pages ajoutées.
 */
final class CustomPageManager
{
    public function __construct(
        private readonly Database $database,
        private readonly CustomPageRepository $repository,
        private readonly CustomPageTranslationRepository $translations,
        private readonly HtmlSanitizer $sanitizer,
        private readonly TokenValidatorInterface $tokenValidator,
        private readonly RedirectRecorderInterface $redirects,
        private readonly ActivityLoggerInterface $activity,
    ) {
    }

    /**
     * @return array{id: int, toast: string}
     */
    public function create(CustomPageInput $input): array
    {
        $bodyHtml = $this->sanitizeAndValidate($input->bodyHtml ?? '');
        $this->assertTextTokens($input);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);

        $pageId = (int) $this->database->transaction(function () use ($input, $bodyHtml, $isOnlineNow): int {
            $id = $this->repository->insert([
                'slug' => $input->slug,
                'status' => $input->status->value,
                'published_at' => $input->publishedAtUtc,
                'is_indexable' => $input->isIndexable ? 1 : 0,
                'ever_published' => $isOnlineNow ? 1 : 0,
            ]);
            $this->saveTranslation($id, 'fr', $input, $bodyHtml);
            $this->redirects->removeFromPath('/' . $input->slug);

            return $id;
        });

        $this->activity->log('page.create', (string) $pageId, ['status' => $input->status->value]);

        return [
            'id' => $pageId,
            'toast' => $input->action !== 'publish' ? 'saved' : ($isOnlineNow ? 'online' : 'scheduled'),
        ];
    }

    public function update(CustomPage $existing, CustomPageInput $input): string
    {
        $previous = $this->translations->findTranslation($existing->id, $input->locale);
        $bodyHtml = $input->bodyHtml !== null
            ? $this->sanitizeAndValidate($input->bodyHtml)
            : ($previous !== null ? $previous->bodyHtml : '');
        $this->assertTextTokens($input);
        $wasOnlineBefore = $existing->status->isOnline($existing->publishedAt);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);

        $this->database->transaction(function () use ($existing, $input, $bodyHtml, $wasOnlineBefore, $isOnlineNow): void {
            if ($input->locale === 'fr') {
                $this->updateFrenchCommon($existing, $input, $wasOnlineBefore, $isOnlineNow);
            } elseif (!$this->repository->bumpVersion($existing->id, $input->version)) {
                throw new CustomPageConflictException('Version obsolète.');
            }
            $this->saveTranslation($existing->id, $input->locale, $input, $bodyHtml);
        });

        $this->activity->log('page.update', (string) $existing->id, [
            'locale' => $input->locale,
            'action' => $input->action,
        ]);

        return $this->resolveUpdateToast($input, $wasOnlineBefore, $isOnlineNow);
    }

    public function delete(CustomPage $page): void
    {
        $this->repository->delete($page->id);
        $this->activity->log('page.delete', (string) $page->id);
    }

    private function updateFrenchCommon(CustomPage $existing, CustomPageInput $input, bool $wasOnlineBefore, bool $isOnlineNow): void
    {
        $hasBeenOnline = $existing->everPublished || $wasOnlineBefore;
        $updated = $this->repository->updateWithVersion($existing->id, $input->version, [
            'slug' => $input->slug,
            'status' => $input->status->value,
            'published_at' => $input->publishedAtUtc,
            'is_indexable' => $input->isIndexable ? 1 : 0,
            'ever_published' => ($hasBeenOnline || $isOnlineNow) ? 1 : 0,
        ]);
        if (!$updated) {
            throw new CustomPageConflictException('Version obsolète.');
        }

        $this->redirects->removeFromPath('/' . $input->slug);
        if ($hasBeenOnline && $existing->slug !== $input->slug) {
            $this->redirects->record('/' . $existing->slug, '/' . $input->slug);
        }
    }

    private function saveTranslation(int $pageId, string $locale, CustomPageInput $input, string $bodyHtml): void
    {
        $this->translations->upsertTranslation($pageId, $locale, [
            'title' => $input->title,
            'summary' => $input->summary,
            'body_html' => $bodyHtml,
            'seo_title' => $input->seoTitle !== '' ? $input->seoTitle : null,
        ]);
    }

    private function sanitizeAndValidate(string $html): string
    {
        $clean = $this->sanitizer->sanitize($html);
        $this->tokenValidator->assertKnownTokens($clean);

        return $clean;
    }

    private function assertTextTokens(CustomPageInput $input): void
    {
        foreach ([$input->title, $input->summary, $input->seoTitle] as $text) {
            $this->tokenValidator->assertKnownTokens($text);
        }
    }

    private function resolveUpdateToast(CustomPageInput $input, bool $wasOnlineBefore, bool $isOnlineNow): string
    {
        if ($input->action === 'unpublish') {
            return $wasOnlineBefore ? 'offline' : 'saved';
        }
        if ($input->action === 'publish') {
            return !$isOnlineNow ? 'scheduled' : ($wasOnlineBefore ? 'saved' : 'online');
        }

        return 'saved';
    }
}
