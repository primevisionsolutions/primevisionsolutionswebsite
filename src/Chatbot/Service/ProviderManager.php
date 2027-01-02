<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Chatbot\Dto\AiProviderInput;
use App\Chatbot\Dto\ProviderCard;
use App\Chatbot\Entity\AiProvider;
use App\Chatbot\Repository\AiProviderRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Ajoute, modifie, ordonne et supprime les fournisseurs, en le journalisant sans aucun secret.
 */
final class ProviderManager
{
    public function __construct(
        private readonly AiProviderRepository $repository,
        private readonly ApiKeyVault $vault,
        private readonly ActivityLoggerInterface $activityLogger,
    ) {
    }

    /** @return list<ProviderCard> */
    public function cards(): array
    {
        $midnight = (new DateTimeImmutable('today', new DateTimeZone('Europe/Paris')))
            ->setTimezone(new DateTimeZone('UTC'));
        $counts = $this->repository->countAnswersSince($midnight->format('Y-m-d H:i:s'));

        return array_map(
            static fn (AiProvider $provider): ProviderCard => new ProviderCard($provider, $counts[$provider->id] ?? 0),
            $this->repository->findAll(),
        );
    }

    public function find(int $id): ?AiProvider
    {
        return $this->repository->findById($id);
    }

    public function create(AiProviderInput $input): void
    {
        $id = $this->repository->insert($input, $this->vault->seal($input->apiKey), $this->vault->hint($input->apiKey));
        $this->activityLogger->log('chatbot.provider.created', (string) $id);
    }

    public function update(AiProvider $provider, AiProviderInput $input): void
    {
        $keep = $input->apiKey === '';
        $this->repository->update(
            $provider->id,
            $input,
            $keep ? $provider->apiKeyCipher : $this->vault->seal($input->apiKey),
            $keep ? $provider->apiKeyHint : $this->vault->hint($input->apiKey),
        );
        $this->activityLogger->log('chatbot.provider.updated', (string) $provider->id);
    }

    public function toggle(AiProvider $provider): void
    {
        $this->repository->setActive($provider->id, !$provider->isActive);
        $this->activityLogger->log(
            $provider->isActive ? 'chatbot.provider.disabled' : 'chatbot.provider.enabled',
            (string) $provider->id,
        );
    }

    /** Échange le fournisseur avec son voisin : -1 pour monter, 1 pour descendre. */
    public function move(AiProvider $provider, int $step): void
    {
        $ids = array_map(static fn (AiProvider $p): int => $p->id, $this->repository->findAll());
        $index = array_search($provider->id, $ids, true);
        if ($index === false || !isset($ids[$index + $step])) {
            return;
        }
        [$ids[$index], $ids[$index + $step]] = [$ids[$index + $step], $ids[$index]];
        $this->repository->reorder(array_values($ids));
        $this->activityLogger->log('chatbot.provider.moved', (string) $provider->id);
    }

    public function delete(AiProvider $provider): void
    {
        $this->repository->delete($provider->id);
        $this->activityLogger->log('chatbot.provider.deleted', (string) $provider->id);
    }
}
