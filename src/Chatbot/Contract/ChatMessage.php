<?php

declare(strict_types=1);

namespace App\Chatbot\Contract;

/**
 * Question d'un visiteur, avec l'empreinte de sa session et la langue de la page.
 */
final readonly class ChatMessage
{
    public function __construct(
        public string $text,
        public string $sessionHash,
        public string $locale,
        public ?string $conversationId = null,
        public ?string $suggestion = null,
    ) {
    }
}
