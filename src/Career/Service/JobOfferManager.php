<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Career\Dto\JobOfferInput;
use App\Career\Entity\JobOffer;
use App\Career\Repository\JobOfferRepository;
use App\Career\Repository\JobOfferTranslationRepository;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Database\Database;
use App\Core\Security\HtmlSanitizer;
use App\Seo\Contract\RedirectRecorderInterface;

/**
 * Orchestre la création, la mise à jour, les redirections et la suppression sûre des offres.
 */
final class JobOfferManager
{
    public function __construct(
        private readonly Database $database,
        private readonly JobOfferRepository $repository,
        private readonly JobOfferTranslationRepository $translations,
        private readonly HtmlSanitizer $sanitizer,
        private readonly TokenValidatorInterface $tokenValidator,
        private readonly RedirectRecorderInterface $redirects,
        private readonly ActivityLoggerInterface $activity,
    ) {
    }

    /**
     * @return array{id: int, toast: string}
     */
    public function create(JobOfferInput $input): array
    {
        $descriptionHtml = $this->sanitizeAndValidate($input->descriptionHtml ?? '');
        $this->assertAllTokens($input);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);

        $offerId = (int) $this->database->transaction(function () use ($input, $descriptionHtml, $isOnlineNow): int {
            $id = $this->repository->insert($this->commonDbPayload($input, $isOnlineNow));
            $this->saveTranslation($id, 'fr', $input, $descriptionHtml);
            $this->redirects->removeFromPath('/carrieres/' . $input->slug);

            return $id;
        });

        $this->activity->log('job_offer.create', (string) $offerId, ['status' => $input->status->value]);

        return [
            'id' => $offerId,
            'toast' => $this->resolveCreateToast($input, $isOnlineNow),
        ];
    }

    public function update(JobOffer $existing, JobOfferInput $input): string
    {
        $previous = $this->translations->findTranslation($existing->id, $input->locale);
        $descriptionHtml = $input->descriptionHtml !== null
            ? $this->sanitizeAndValidate($input->descriptionHtml)
            : ($previous !== null ? $previous->descriptionHtml : '');
        $this->assertAllTokens($input);
        $wasOnlineBefore = $existing->status->isOnline($existing->publishedAt);
        $isOnlineNow = $input->status->isOnline($input->publishedAtUtc);

        $this->database->transaction(function () use ($existing, $input, $descriptionHtml, $wasOnlineBefore, $isOnlineNow): void {
            if ($input->locale === 'fr') {
                $this->updateFrenchCommon($existing, $input, $wasOnlineBefore, $isOnlineNow);
            } elseif (!$this->repository->bumpVersion($existing->id, $input->version)) {
                throw new JobOfferConflictException('Version obsolète.');
            }
            $this->saveTranslation($existing->id, $input->locale, $input, $descriptionHtml);
        });

        $this->activity->log('job_offer.update', (string) $existing->id, [
            'locale' => $input->locale,
            'action' => $input->action,
        ]);

        return $this->resolveUpdateToast($input, $wasOnlineBefore, $isOnlineNow);
    }

    public function delete(JobOffer $offer): void
    {
        $this->database->transaction(function () use ($offer): void {
            $this->repository->deleteDetachingApplications($offer->id);
        });
        $this->activity->log('job_offer.delete', (string) $offer->id);
    }

    private function updateFrenchCommon(JobOffer $existing, JobOfferInput $input, bool $wasOnlineBefore, bool $isOnlineNow): void
    {
        $hasBeenOnline = $existing->everPublished || $wasOnlineBefore;
        $updated = $this->repository->updateWithVersion(
            $existing->id,
            $input->version,
            $this->commonDbPayload($input, $hasBeenOnline || $isOnlineNow),
        );
        if (!$updated) {
            throw new JobOfferConflictException('Version obsolète.');
        }

        $this->redirects->removeFromPath('/carrieres/' . $input->slug);
        if ($hasBeenOnline && $existing->slug !== $input->slug) {
            $this->redirects->record('/carrieres/' . $existing->slug, '/carrieres/' . $input->slug);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function commonDbPayload(JobOfferInput $input, bool $everPublished): array
    {
        return [
            'slug' => $input->slug,
            'reference' => $input->reference,
            'skills' => $input->skills,
            'is_featured' => $input->isFeatured ? 1 : 0,
            'status' => $input->status->value,
            'published_at' => $input->publishedAtUtc,
            'is_indexable' => $input->isIndexable ? 1 : 0,
            'ever_published' => $everPublished ? 1 : 0,
        ];
    }

    private function saveTranslation(int $offerId, string $locale, JobOfferInput $input, string $descriptionHtml): void
    {
        $this->translations->upsertTranslation($offerId, $locale, [
            'title' => $input->title,
            'department' => $input->department,
            'contract_type' => $input->contractType,
            'location' => $input->location,
            'remote_policy' => $input->remotePolicy,
            'work_hours' => $input->workHours,
            'salary' => $input->salary,
            'experience' => $input->experience,
            'skills' => $input->skills,
            'summary' => $input->summary,
            'description_html' => $descriptionHtml,
            'missions_json' => $this->encodeJson($input->missions),
            'profile_json' => $this->encodeJson($input->profile),
            'benefits_json' => $this->encodeJson($input->benefits),
            'seo_title' => $input->seoTitle !== '' ? $input->seoTitle : null,
        ]);
    }

    private function sanitizeAndValidate(string $html): string
    {
        $clean = $this->sanitizer->sanitize($html);
        $this->tokenValidator->assertKnownTokens($clean);

        return $clean;
    }

    private function assertAllTokens(JobOfferInput $input): void
    {
        $texts = [
            $input->title, $input->department, $input->contractType, $input->location,
            $input->remotePolicy, $input->workHours, $input->salary, $input->experience,
            $input->summary, $input->seoTitle, $input->reference, $input->skills,
        ];
        foreach ($texts as $text) {
            $this->tokenValidator->assertKnownTokens($text);
        }
        foreach (array_merge($input->missions, $input->profile, $input->benefits) as $item) {
            $this->tokenValidator->assertKnownTokens($item);
        }
    }

    private function resolveCreateToast(JobOfferInput $input, bool $isOnlineNow): string
    {
        if ($input->action === 'close') {
            return 'closed';
        }

        return $input->action !== 'publish' ? 'saved' : ($isOnlineNow ? 'online' : 'scheduled');
    }

    private function resolveUpdateToast(JobOfferInput $input, bool $wasOnlineBefore, bool $isOnlineNow): string
    {
        if ($input->action === 'close') {
            return 'closed';
        }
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

    private function encodeJson(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
