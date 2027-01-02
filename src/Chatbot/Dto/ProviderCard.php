<?php

declare(strict_types=1);

namespace App\Chatbot\Dto;

use App\Chatbot\Entity\AiProvider;

/**
 * Fournisseur tel que l'écran le montre : avec ses questions du jour.
 */
final readonly class ProviderCard
{
    public function __construct(
        public AiProvider $provider,
        public int $questionsToday,
    ) {
    }

    public function limitReached(): bool
    {
        return $this->provider->dailyLimit !== null && $this->questionsToday >= $this->provider->dailyLimit;
    }

    /** Part de la limite utilisée, de 0 à 100. */
    public function usagePercent(): int
    {
        if ($this->provider->dailyLimit === null) {
            return 0;
        }

        return min(100, intdiv($this->questionsToday * 100, $this->provider->dailyLimit));
    }
}
