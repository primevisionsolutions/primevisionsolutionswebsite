<?php

declare(strict_types=1);

namespace App\Chatbot\Dto;

/**
 * Réponse obtenue et fournisseur qui l'a donnée.
 */
final readonly class RelayedAnswer
{
    public function __construct(
        public int $providerId,
        public CompletionResult $result,
    ) {
    }
}
