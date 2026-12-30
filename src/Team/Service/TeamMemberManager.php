<?php

declare(strict_types=1);

namespace App\Team\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Database\Database;
use App\Media\Contract\MediaStorageInterface;
use App\Seo\Contract\RedirectRecorderInterface;
use App\Team\Dto\TeamMemberInput;
use App\Team\Entity\TeamMember;
use App\Team\Repository\TeamMemberRepository;
use App\Team\Repository\TeamMemberTranslationRepository;

/**
 * Orchestre la création, la mise à jour, les redirections et la suppression sûre des fiches équipe.
 */
final class TeamMemberManager
{
    public function __construct(
        private readonly Database $database,
        private readonly TeamMemberRepository $repository,
        private readonly TeamMemberTranslationRepository $translations,
        private readonly TokenValidatorInterface $tokenValidator,
        private readonly MediaStorageInterface $media,
        private readonly RedirectRecorderInterface $redirects,
        private readonly ActivityLoggerInterface $activity,
    ) {
    }

    /**
     * @return array{id: int, toast: string}
     */
    public function create(TeamMemberInput $input): array
    {
        $this->assertTokens($input);

        $memberId = (int) $this->database->transaction(function () use ($input): int {
            $id = $this->repository->insert([
                'full_name' => $input->fullName,
                'slug' => $input->slug,
                'photo_media_id' => $input->photoMediaId,
                'sort_order' => $input->sortOrder,
                'is_visible' => $input->isVisible ? 1 : 0,
                'ever_published' => $input->isVisible ? 1 : 0,
            ]);
            $this->translations->upsertTranslation($id, 'fr', $input->roleTitle, $input->bio);
            if ($input->photoMediaId !== null) {
                $this->media->saveAlt($input->photoMediaId, 'fr', $input->photoAlt);
            }
            $this->redirects->removeFromPath('/equipe/' . $input->slug);

            return $id;
        });

        $this->activity->log('team.create', (string) $memberId, ['visible' => $input->isVisible]);

        return ['id' => $memberId, 'toast' => $input->action === 'publish' ? 'published' : 'saved'];
    }

    public function update(TeamMember $existing, TeamMemberInput $input): string
    {
        $this->assertTokens($input);
        $wasVisible = $existing->isVisible;

        $this->database->transaction(function () use ($existing, $input, $wasVisible): void {
            if ($input->locale === 'fr') {
                $this->updateFrenchCommon($existing, $input, $wasVisible);
            } elseif (!$this->repository->bumpVersion($existing->id, $input->version)) {
                throw new TeamMemberConflictException('Version obsolète.');
            }
            $this->translations->upsertTranslation($existing->id, $input->locale, $input->roleTitle, $input->bio);
            if ($input->photoMediaId !== null) {
                $this->media->saveAlt($input->photoMediaId, $input->locale, $input->photoAlt);
            }
        });

        $this->activity->log('team.update', (string) $existing->id, [
            'locale' => $input->locale,
            'action' => $input->action,
        ]);

        return match ($input->action) {
            'publish' => $wasVisible ? 'saved' : 'published',
            'hide' => 'hidden',
            default => 'saved',
        };
    }

    public function delete(TeamMember $member): void
    {
        $this->database->transaction(function () use ($member): void {
            $this->repository->deleteDetachingArticles($member->id);
        });
        $this->activity->log('team.delete', (string) $member->id);
    }

    private function updateFrenchCommon(TeamMember $existing, TeamMemberInput $input, bool $wasVisible): void
    {
        $hasBeenOnline = $existing->everPublished || $wasVisible;
        $updated = $this->repository->updateWithVersion($existing->id, $input->version, [
            'full_name' => $input->fullName,
            'slug' => $input->slug,
            'photo_media_id' => $input->photoMediaId,
            'sort_order' => $input->sortOrder,
            'is_visible' => $input->isVisible ? 1 : 0,
            'ever_published' => ($hasBeenOnline || $input->isVisible) ? 1 : 0,
        ]);
        if (!$updated) {
            throw new TeamMemberConflictException('Version obsolète.');
        }

        $this->redirects->removeFromPath('/equipe/' . $input->slug);
        if ($hasBeenOnline && $existing->slug !== $input->slug) {
            $this->redirects->record('/equipe/' . $existing->slug, '/equipe/' . $input->slug);
        }
    }

    private function assertTokens(TeamMemberInput $input): void
    {
        $this->tokenValidator->assertKnownTokens($input->roleTitle);
        $this->tokenValidator->assertKnownTokens($input->bio);
    }
}
