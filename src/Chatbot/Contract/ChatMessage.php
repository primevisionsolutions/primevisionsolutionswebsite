<?php

declare(strict_types=1);

namespace App\Chatbot\Contract;

/**
 * Message soumis au service de chatbot.
 */
final readonly class ChatMessage
{
    public function __construct(
        public string $text,
        public ?string $conversationId = null,
    ) {
    }
}
