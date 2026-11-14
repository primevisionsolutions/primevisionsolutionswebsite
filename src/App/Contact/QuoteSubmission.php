<?php

declare(strict_types=1);

namespace App\Contact;

/**
 * Résultat de l'envoi d'une demande de devis.
 */
final class QuoteSubmission
{
    /** La base est configurée mais l'enregistrement a échoué : rien n'a été envoyé. */
    public const NOT_SAVED = 'not_saved';
    /** Pas de base et l'e-mail n'est pas parti : la demande est perdue. */
    public const NOT_SENT = 'not_sent';
    /** Demande enregistrée et/ou transmise par e-mail. */
    public const DONE = 'done';

    public function __construct(
        public readonly string $status,
        public readonly string $serviceLabel,
        public readonly bool $mailSent,
    ) {}

    public function succeeded(): bool
    {
        return $this->status === self::DONE;
    }
}
