<?php

declare(strict_types=1);

namespace App\ClientLogo\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\ClientLogo\Dto\ClientLogoInput;
use App\ClientLogo\Entity\ClientLogo;
use App\ClientLogo\Repository\ClientLogoRepository;
use App\Core\Database\Database;
use App\Media\Contract\MediaStorageInterface;

/**
 * Orchestre la création, la mise à jour transactionnelle et la suppression des logos clients.
 */
final class ClientLogoManager
{
    public function __construct(
        private readonly Database $database,
        private readonly ClientLogoRepository $repository,
        private readonly MediaStorageInterface $media,
        private readonly ActivityLoggerInterface $activity,
    ) {
    }

    /**
     * @return array{id: int, toast: string}
     */
    public function create(ClientLogoInput $input): array
    {
        $logoId = (int) $this->database->transaction(function () use ($input): int {
            $id = $this->repository->insert([
                'name' => $input->name,
                'logo_media_id' => $input->logoMediaId,
                'website_url' => $input->websiteUrl !== '' ? $input->websiteUrl : null,
                'sort_order' => $input->sortOrder,
                'is_visible' => $input->isVisible ? 1 : 0,
            ]);
            if ($input->logoMediaId !== null) {
                $this->media->saveAlt($input->logoMediaId, 'fr', $input->name);
            }

            return $id;
        });

        $this->activity->log('client_logo.create', (string) $logoId, ['visible' => $input->isVisible]);

        return ['id' => $logoId, 'toast' => $input->action === 'publish' ? 'published' : 'saved'];
    }

    public function update(ClientLogo $existing, ClientLogoInput $input): string
    {
        $wasVisible = $existing->isVisible;

        $this->database->transaction(function () use ($existing, $input): void {
            $updated = $this->repository->updateWithVersion($existing->id, $input->version, [
                'name' => $input->name,
                'logo_media_id' => $input->logoMediaId,
                'website_url' => $input->websiteUrl !== '' ? $input->websiteUrl : null,
                'sort_order' => $input->sortOrder,
                'is_visible' => $input->isVisible ? 1 : 0,
            ]);
            if (!$updated) {
                throw new ClientLogoConflictException('Version obsolète.');
            }
            if ($input->logoMediaId !== null) {
                $this->media->saveAlt($input->logoMediaId, 'fr', $input->name);
            }
        });

        $this->activity->log('client_logo.update', (string) $existing->id, ['action' => $input->action]);

        return match ($input->action) {
            'publish' => $wasVisible ? 'saved' : 'published',
            'hide' => 'hidden',
            default => 'saved',
        };
    }

    public function delete(ClientLogo $logo): void
    {
        $this->repository->delete($logo->id);
        $this->activity->log('client_logo.delete', (string) $logo->id);
    }
}
