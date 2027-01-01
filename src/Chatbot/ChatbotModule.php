<?php

declare(strict_types=1);

namespace App\Chatbot;

use App\Chatbot\Contract\ChatbotInterface;
use App\Chatbot\Controller\Admin\ChatbotController as AdminChatbotController;
use App\Chatbot\Controller\Admin\ProviderController;
use App\Chatbot\Controller\Site\ChatbotController;
use App\Chatbot\Service\ApiKeyVault;
use App\Chatbot\Service\DisabledChatbot;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\Http\JsonPosterInterface;
use App\Core\Http\SafeHttpClient;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Shared\Security\SecretCipher;

/**
 * Enregistre l'onglet « Chatbot » du dashboard et les routes réservées du site.
 */
final class ChatbotModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(ChatbotInterface::class, DisabledChatbot::class);
        $container->bind(JsonPosterInterface::class, SafeHttpClient::class);
        $container->factory(ApiKeyVault::class, static function (Container $c): ApiKeyVault {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $keys = $config->array('keys');

            return new ApiKeyVault(new SecretCipher((string) ($keys['ai_encryption'] ?? ''), 'AI_ENCRYPTION_KEY'));
        });
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('chatbot_ask', ['POST'], '/chatbot-ask', [ChatbotController::class, 'ask']);
        $routes->add('chatbot_lead', ['POST'], '/chatbot-lead', [ChatbotController::class, 'lead']);

        $this->adminRoutes($routes);
    }

    private function adminRoutes(RouteCollector $routes): void
    {
        $routes->add('admin_chatbot_index', ['GET'], '/admin/chatbot', [AdminChatbotController::class, 'index'], AccountRole::Admin);
        $routes->add('admin_chatbot_switch', ['POST'], '/admin/chatbot/activer', [AdminChatbotController::class, 'toggle'], AccountRole::Admin);

        $base = '/admin/chatbot/fournisseurs';
        $routes->add('admin_chatbot_provider_create', ['POST'], $base, [ProviderController::class, 'create'], AccountRole::Admin);
        $routes->add('admin_chatbot_provider_update', ['POST'], $base . '/{id:\d+}', [ProviderController::class, 'update'], AccountRole::Admin);
        $routes->add('admin_chatbot_provider_delete', ['POST'], $base . '/{id:\d+}/supprimer', [ProviderController::class, 'delete'], AccountRole::Admin);
        $routes->add('admin_chatbot_provider_toggle', ['POST'], $base . '/{id:\d+}/activer', [ProviderController::class, 'toggle'], AccountRole::Admin);
        $routes->add('admin_chatbot_provider_move', ['POST'], $base . '/{id:\d+}/deplacer', [ProviderController::class, 'move'], AccountRole::Admin);
        $routes->add('admin_chatbot_provider_test', ['POST'], $base . '/{id:\d+}/tester', [ProviderController::class, 'test'], AccountRole::Admin);
    }
}
