<?php

declare(strict_types=1);

namespace App\Chatbot\Dto;

use App\Chatbot\Enum\ProviderFailure;

/**
 * Résultat d'un appel à un fournisseur : un texte, ou la raison de l'échec.
 */
final readonly class CompletionResult
{
    public function __construct(
        public string $text,
        public ?ProviderFailure $failure,
        public int $durationMs,
        public ?int $tokensSent = null,
        public ?int $tokensReceived = null,
        public ?int $retryAfter = null,
    ) {
    }

    public static function failed(ProviderFailure $failure, int $durationMs = 0, ?int $retryAfter = null): self
    {
        return new self('', $failure, $durationMs, retryAfter: $retryAfter);
    }
}
