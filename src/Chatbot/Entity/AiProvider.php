<?php

declare(strict_types=1);

namespace App\Chatbot\Entity;

/**
 * Fournisseur d'IA enregistré. La clé n'existe ici que chiffrée.
 */
final readonly class AiProvider
{
    public function __construct(
        public int $id,
        public string $name,
        public string $baseUrl,
        public string $model,
        public string $apiKeyCipher,
        public string $apiKeyHint,
        public bool $isActive,
        public int $position,
        public ?int $dailyLimit,
        public ?string $cooldownUntil = null,
        public ?string $lastFailure = null,
        public ?string $failedAt = null,
    ) {
    }
}
