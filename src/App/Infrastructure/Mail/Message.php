<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

/**
 * E-mail texte à envoyer (valeur immuable).
 */
final class Message
{
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $body,
        public readonly string $fromEmail,
        public readonly string $fromName = '',
        public readonly string $replyTo = '',
    ) {
    }
}
