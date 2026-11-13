<?php

declare(strict_types=1);

namespace App\Leads;

use App\Support\Lang;

/**
 * Règles communes d'un formulaire de lead : jeton CSRF, limites d'envoi, taille du corps JSON
 * et messages des étapes communes (méthode, corps illisible, session expirée, champ piège, limite atteinte).
 */
final class LeadPolicy
{
    /**
     * @param array{fr:string, en:string, it:string} $invalidPayload
     * @param array{fr:string, en:string, it:string} $sessionExpired
     * @param array{fr:string, en:string, it:string} $honeypot
     * @param array{fr:string, en:string, it:string} $tooManyRequests
     */
    public function __construct(
        public readonly string $csrfKey,
        public readonly string $historyKey,
        public readonly int $maxPerSession,
        public readonly string $rateLimitKey,
        public readonly int $maxPerIp,
        public readonly int $maxBodyBytes,
        public readonly int $maxJsonDepth,
        public readonly array $invalidPayload,
        public readonly array $sessionExpired,
        public readonly array $honeypot,
        public readonly array $tooManyRequests,
        public readonly int $windowSeconds = 3600,
    ) {
    }

    /** @param array{fr:string, en:string, it:string} $message */
    public static function say(array $message, Lang $lang): string
    {
        return $lang->pick($message['fr'], $message['en'], $message['it']);
    }
}
