<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

/**
 * Mailer de test : conserve les messages au lieu de les envoyer.
 */
final class InMemoryMailer implements Mailer
{
    /** @var list<Message> */
    public array $sent = [];

    public function __construct(private readonly bool $accept = true)
    {
    }

    public function send(Message $message): bool
    {
        $this->sent[] = $message;

        return $this->accept;
    }
}
