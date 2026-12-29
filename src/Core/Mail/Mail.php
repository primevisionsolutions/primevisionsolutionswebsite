<?php

declare(strict_types=1);

namespace App\Core\Mail;

/**
 * Représente un message électronique à envoyer en texte et en HTML.
 */
final readonly class Mail
{
    public function __construct(
        public string $to,
        public string $subject,
        public string $htmlBody,
        public string $textBody,
        public ?string $replyTo = null,
        public ?string $replyToName = null,
        public ?string $toName = null,
    ) {
    }
}
