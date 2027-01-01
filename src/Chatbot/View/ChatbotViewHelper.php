<?php

declare(strict_types=1);

namespace App\Chatbot\View;

use App\Chatbot\Contract\ChatbotInterface;
use App\Core\View\ViewHelperInterface;
use Closure;

/**
 * Dit au gabarit du site s'il doit afficher la bulle : rien n'apparaît tant que le chatbot est désactivé.
 */
final class ChatbotViewHelper implements ViewHelperInterface
{
    public function __construct(
        private readonly ChatbotInterface $chatbot,
    ) {
    }

    /**
     * @return array<string, Closure>
     */
    public function functions(): array
    {
        return ['chatbot_enabled' => fn (): bool => $this->chatbot->isEnabled()];
    }
}
