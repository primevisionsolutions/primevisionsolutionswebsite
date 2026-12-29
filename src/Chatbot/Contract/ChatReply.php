<?php

declare(strict_types=1);

namespace App\Chatbot\Contract;

/**
 * Réponse retournée par le service de chatbot.
 */
final readonly class ChatReply
{
    public function __construct(
        public string $text,
    ) {
    }
}
