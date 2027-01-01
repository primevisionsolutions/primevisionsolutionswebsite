<?php

declare(strict_types=1);

namespace App\Chatbot\Enum;

/**
 * Raisons d'échec d'un appel à un fournisseur d'IA.
 */
enum ProviderFailure: string
{
    case Unauthorized = 'unauthorized';
    case PaymentRequired = 'payment_required';
    case RateLimited = 'rate_limited';
    case ServerError = 'server_error';
    case Timeout = 'timeout';
    case EmptyResponse = 'empty_response';
    case Unusable = 'unusable';
    case UnsafeUrl = 'unsafe_url';
    case KeyUnavailable = 'key_unavailable';

    /** Clé du message affiché dans le dashboard. */
    public function messageKey(): string
    {
        return match ($this) {
            self::Unauthorized => 'admin.chatbot.test.unauthorized',
            self::PaymentRequired, self::RateLimited => 'admin.chatbot.test.limit',
            self::Timeout => 'admin.chatbot.test.timeout',
            self::ServerError, self::EmptyResponse, self::Unusable => 'admin.chatbot.test.unusable',
            self::UnsafeUrl => 'admin.chatbot.error.unsafe_url',
            self::KeyUnavailable => 'admin.chatbot.error.key_unavailable',
        };
    }
}
