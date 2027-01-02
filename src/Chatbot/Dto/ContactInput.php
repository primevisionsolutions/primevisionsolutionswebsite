<?php

declare(strict_types=1);

namespace App\Chatbot\Dto;

/**
 * Demande de contact validée, saisie dans la fenêtre du chatbot.
 */
final readonly class ContactInput
{
    public function __construct(
        public string $name,
        public string $email,
        public string $message,
    ) {
    }
}
