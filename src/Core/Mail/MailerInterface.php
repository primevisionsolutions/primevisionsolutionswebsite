<?php

declare(strict_types=1);

namespace App\Core\Mail;

/**
 * Contrat d'envoi des courriers électroniques du site.
 */
interface MailerInterface
{
    public function send(Mail $mail): bool;
}
