<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Repository\ChatPassageRepository;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Rend l'onglet « Chatbot », avec au besoin le panneau d'un fournisseur et le dernier message.
 */
final class ChatbotScreen
{
    public function __construct(
        private readonly ProviderManager $providers,
        private readonly SettingsInterface $settings,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly ChatPassageRepository $passages,
        private readonly ChatLimits $limits,
    ) {
    }

    /**
     * @param array{id: int, name: string, base_url: string, model: string, daily_limit: string, error: string}|null $panel
     */
    public function render(Request $request, ?array $panel = null, int $confirmDelete = 0, int $status = 200): Response
    {
        $notice = $this->session->consumeFlash('chatbot_notice');
        $test = $this->session->consumeFlash('chatbot_test');

        $html = $this->views->create($request)->render('admin/chatbot/index', [
            'cards' => $this->providers->cards(),
            'enabled' => (bool) $this->settings->get(SettingKey::ChatbotEnabled),
            'panel' => $panel,
            'confirmDelete' => $confirmDelete,
            'notice' => is_array($notice) ? $notice : null,
            'test' => is_array($test) ? $test : null,
            'activeRoute' => 'admin_chatbot_index',
            'knowledge' => $this->passages->stats(),
            'perSession' => $this->limits->perSession(),
            'perIp' => $this->limits->perIp(),
        ]);

        return Response::html($html, $status);
    }
}
