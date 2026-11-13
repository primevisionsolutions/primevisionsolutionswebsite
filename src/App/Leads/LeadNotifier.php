<?php

declare(strict_types=1);

namespace App\Leads;

use App\Infrastructure\Mail\Mailer;
use App\Infrastructure\Mail\Message;
use DateTimeImmutable;

/**
 * Notification e-mail de l'équipe à chaque nouveau lead.
 */
final class LeadNotifier
{
    private const SENDER_NAME = 'Prime Vision Solutions';

    public function __construct(private readonly Mailer $mailer)
    {
    }

    public function notify(string $recipient, string $subject, string $body, string $replyTo): bool
    {
        return $this->mailer->send(new Message($recipient, $subject, $body, $recipient, self::SENDER_NAME, $replyTo));
    }

    /**
     * Corps standard : en-tête, coordonnées, résumé du besoin et date du consentement.
     */
    public static function standardBody(
        string $intro,
        string $name,
        string $company,
        string $email,
        string $phone,
        string $summary,
        DateTimeImmutable $consentAt,
    ): string {
        return $intro."\n\n"
            ."Nom : {$name}\n"
            .($company !== '' ? "Entreprise : {$company}\n" : '')
            ."E-mail : {$email}\n"
            .($phone !== '' ? "Téléphone : {$phone}\n" : '')
            ."\n".$summary."\n\n"
            .'Consentement donné le : '.$consentAt->format('Y-m-d H:i:s');
    }
}
