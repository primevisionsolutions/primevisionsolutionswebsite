<?php

declare(strict_types=1);

namespace App\Chatbot\Contract;

/**
 * Contrat du service de chatbot IA, implémenté par DisabledChatbot jusqu'au prompt 32.
 */
interface ChatbotInterface
{
    public function isEnabled(): bool;

    public function reply(ChatMessage $message): ChatReply;
}
