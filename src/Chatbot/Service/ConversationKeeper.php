<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Contract\ChatMessage;
use App\Chatbot\Repository\ChatConversationRepository;

/**
 * Retrouve ou ouvre la conversation d'un visiteur ; chaque ouverture efface les conversations périmées.
 */
final class ConversationKeeper
{
    public const int RETENTION_DAYS = 90;

    public function __construct(
        private readonly ChatConversationRepository $repository,
    ) {
    }

    /** @return array{id: int, publicId: string} */
    public function resolve(ChatMessage $message): array
    {
        $publicId = $message->conversationId ?? '';
        if (preg_match('/\A[a-f0-9]{32}\z/', $publicId) === 1) {
            $id = $this->repository->findOwned($publicId, $message->sessionHash);
            if ($id !== null) {
                return ['id' => $id, 'publicId' => $publicId];
            }
        }
        $this->repository->deleteOlderThan(self::RETENTION_DAYS);
        $publicId = bin2hex(random_bytes(16));

        return ['id' => $this->repository->create($publicId, $message->sessionHash, $message->locale), 'publicId' => $publicId];
    }
}
