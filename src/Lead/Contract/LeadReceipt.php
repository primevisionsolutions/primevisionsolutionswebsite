<?php

declare(strict_types=1);

namespace App\Lead\Contract;

/**
 * Confirmation retournée après l'enregistrement d'une demande.
 */
final readonly class LeadReceipt
{
    public function __construct(
        public string $reference,
        public bool $mailSent,
    ) {
    }
}
