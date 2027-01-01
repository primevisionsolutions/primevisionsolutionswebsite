<?php

declare(strict_types=1);

namespace App\Chatbot\Controller\Admin;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Chatbot\Service\KnowledgeBuilder;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Http\RequestInput;

/**
 * Reconstruit la mémoire du chatbot et enregistre ses limites de questions.
 */
final class KnowledgeController
{
    private const int MAX_LIMIT = 1000;

    public function __construct(
        private readonly KnowledgeBuilder $builder,
        private readonly SettingsInterface $settings,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly Session $session,
        private readonly RequestInput $input,
    ) {
    }

    public function rebuild(Request $request): Response
    {
        $total = $this->builder->rebuild();
        $this->activityLogger->log('chatbot.knowledge.rebuilt', 'chatbot', ['passages' => $total]);
        $this->session->flash('admin_toast', 'admin.chatbot.knowledge.rebuilt');

        return new RedirectResponse('/admin/chatbot');
    }

    public function limits(Request $request): Response
    {
        $perSession = $this->input->postString($request, 'per_session');
        $perIp = $this->input->postString($request, 'per_ip');
        if (!$this->isLimit($perSession) || !$this->isLimit($perIp)) {
            $this->session->flash('admin_toast', 'admin.chatbot.limits.invalid');

            return new RedirectResponse('/admin/chatbot');
        }
        $this->settings->set(SettingKey::ChatbotHourlySession, $perSession);
        $this->settings->set(SettingKey::ChatbotHourlyIp, $perIp);
        $this->activityLogger->log('chatbot.limits.updated', 'chatbot');
        $this->session->flash('admin_toast', 'admin.chatbot.limits.saved');

        return new RedirectResponse('/admin/chatbot');
    }

    private function isLimit(string $value): bool
    {
        return ctype_digit($value) && (int) $value >= 1 && (int) $value <= self::MAX_LIMIT;
    }
}
