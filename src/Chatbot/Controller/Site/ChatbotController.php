<?php

declare(strict_types=1);

namespace App\Chatbot\Controller\Site;

use App\Chatbot\Contract\ChatbotInterface;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;

/**
 * Point d'entrée réservé du chatbot, répondant 404 tant qu'il reste désactivé.
 */
final class ChatbotController
{
    public function __construct(
        private readonly ChatbotInterface $chatbot,
    ) {
    }

    /**
     * @param array<string, string> $params
     */
    public function ask(Request $request, array $params = []): Response
    {
        if (!$this->chatbot->isEnabled()) {
            throw new HttpException(404, 'Page introuvable.');
        }

        throw new HttpException(404, 'Page introuvable.');
    }

    /**
     * @param array<string, string> $params
     */
    public function lead(Request $request, array $params = []): Response
    {
        if (!$this->chatbot->isEnabled()) {
            throw new HttpException(404, 'Page introuvable.');
        }

        throw new HttpException(404, 'Page introuvable.');
    }
}
