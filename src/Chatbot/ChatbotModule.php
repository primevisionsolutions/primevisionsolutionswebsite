<?php

declare(strict_types=1);

namespace App\Chatbot;

use App\Chatbot\Contract\ChatbotInterface;
use App\Chatbot\Controller\Site\ChatbotController;
use App\Chatbot\Service\DisabledChatbot;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;

/**
 * Enregistre le contrat inactif et les routes réservées du futur chatbot IA.
 */
final class ChatbotModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(ChatbotInterface::class, DisabledChatbot::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('chatbot_ask', ['POST'], '/chatbot-ask', [ChatbotController::class, 'ask']);
        $routes->add('chatbot_lead', ['POST'], '/chatbot-lead', [ChatbotController::class, 'lead']);
    }
}
