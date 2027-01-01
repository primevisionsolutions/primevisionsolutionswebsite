<?php

declare(strict_types=1);

namespace App\Chatbot\Dto;

/**
 * Données validées du panneau « fournisseur ». Une clé vide conserve la clé actuelle.
 */
final readonly class AiProviderInput
{
    public function __construct(
        public string $name,
        public string $baseUrl,
        public string $model,
        #[\SensitiveParameter] public string $apiKey,
        public ?int $dailyLimit,
    ) {
    }
}
