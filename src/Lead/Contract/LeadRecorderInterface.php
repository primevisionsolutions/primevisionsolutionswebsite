<?php

declare(strict_types=1);

namespace App\Lead\Contract;

/**
 * Contrat d'enregistrement d'une demande puis d'envoi de son e-mail de notification.
 */
interface LeadRecorderInterface
{
    public function record(LeadInput $input): LeadReceipt;
}
