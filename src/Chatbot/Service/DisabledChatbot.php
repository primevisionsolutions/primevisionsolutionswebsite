<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Contract\ChatbotInterface;
use App\Chatbot\Contract\ChatMessage;
use App\Chatbot\Contract\ChatReply;
use LogicException;

/**
 * Implémentation inactive du chatbot tant que la fonctionnalité n'est pas développée.
 */
final class DisabledChatbot implements ChatbotInterface
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function reply(ChatMessage $message): ChatReply
    {
        throw new LogicException('Le chatbot est désactivé.');
    }
}
