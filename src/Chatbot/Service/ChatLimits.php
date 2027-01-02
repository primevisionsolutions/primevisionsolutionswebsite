<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Core\Database\Database;
use App\Core\Security\RateLimiter;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Security\ClientKey;

/**
 * Limites horaires du chatbot, par session et par adresse IP ; celles des questions se règlent dans l'onglet.
 */
final class ChatLimits
{
    private const int HOUR = 3600;

    public function __construct(
        private readonly Database $database,
        private readonly SettingsInterface $settings,
        private readonly ClientKey $clientKey,
    ) {
    }

    public function allowQuestion(string $sessionId, string $ip): bool
    {
        return $this->allow('chat_question', $sessionId, $ip, $this->perSession(), $this->perIp());
    }

    /** Les réponses écrites ne coûtent rien : seule une rafale anormale est arrêtée. */
    public function allowWritten(string $sessionId, string $ip): bool
    {
        return $this->allow('chat_written', $sessionId, $ip, 60, 120);
    }

    public function allowContact(string $sessionId, string $ip): bool
    {
        return $this->allow('chatbot_lead', $sessionId, $ip, 4, 8);
    }

    public function perSession(): int
    {
        return max(1, (int) $this->settings->get(SettingKey::ChatbotHourlySession));
    }

    public function perIp(): int
    {
        return max(1, (int) $this->settings->get(SettingKey::ChatbotHourlyIp));
    }

    private function allow(string $name, string $sessionId, string $ip, int $perSession, int $perIp): bool
    {
        $limiter = new RateLimiter($this->database, [
            $name . '_session' => ['max' => $perSession, 'window' => self::HOUR],
            $name . '_ip' => ['max' => $perIp, 'window' => self::HOUR],
        ]);

        return $limiter->consume($name . '_session', $this->clientKey->fromSession($sessionId, $name))
            && $limiter->consume($name . '_ip', $this->clientKey->fromIp($ip, $name));
    }
}
