<?php

declare(strict_types=1);

namespace App\Lead\Entity;

use App\Lead\Contract\LeadSource;
use App\Lead\Enum\LeadStatus;

/**
 * Représente une demande de devis enregistrée dans la table lead.
 */
class Lead
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        public readonly int $id,
        public readonly string $reference,
        public readonly LeadSource $source,
        public readonly ?string $serviceCode,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly ?string $company,
        public readonly string $message,
        public readonly array $details,
        public readonly LeadStatus $status,
        public readonly ?string $internalNotes,
        public readonly bool $mailSent,
        public readonly string $consentAt,
        public readonly string $locale,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }
}
