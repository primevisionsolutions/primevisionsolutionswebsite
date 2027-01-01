<?php

declare(strict_types=1);

namespace App\Chatbot\Controller\Admin;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Chatbot\Entity\AiProvider;
use App\Chatbot\Service\ChatbotScreen;
use App\Chatbot\Service\KnowledgeBuilder;
use App\Chatbot\Service\ProviderManager;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Http\RequestInput;

/**
 * Affiche l'onglet « Chatbot » et enregistre son interrupteur général.
 */
final class ChatbotController
{
    public function __construct(
        private readonly ChatbotScreen $screen,
        private readonly ProviderManager $providers,
        private readonly SettingsInterface $settings,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly RequestInput $input,
        private readonly KnowledgeBuilder $builder,
    ) {
    }

    public function index(Request $request): Response
    {
        $wanted = $this->input->queryString($request, 'fournisseur');
        $panel = null;
        if ($wanted === 'nouveau') {
            $panel = $this->panel(null);
        } elseif (ctype_digit($wanted)) {
            $provider = $this->providers->find((int) $wanted);
            $panel = $provider !== null ? $this->panel($provider) : null;
        }

        return $this->screen->render($request, $panel, $this->input->queryInt($request, 'supprimer', 0));
    }

    public function toggle(Request $request): Response
    {
        $enabled = $this->input->postString($request, 'enabled') === '1';
        $this->settings->set(SettingKey::ChatbotEnabled, $enabled);
        // La mémoire n'est pas tenue à jour pendant que le chatbot est masqué.
        if ($enabled) {
            $this->builder->rebuild();
        }
        $this->activityLogger->log($enabled ? 'chatbot.enabled' : 'chatbot.disabled', 'chatbot');

        return new RedirectResponse('/admin/chatbot');
    }

    /** @return array{id: int, name: string, base_url: string, model: string, daily_limit: string, error: string} */
    private function panel(?AiProvider $provider): array
    {
        return [
            'id' => $provider->id ?? 0,
            'name' => $provider->name ?? '',
            'base_url' => $provider->baseUrl ?? '',
            'model' => $provider->model ?? '',
            'daily_limit' => (string) ($provider->dailyLimit ?? ''),
            'error' => '',
        ];
    }
}
