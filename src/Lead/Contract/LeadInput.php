<?php

declare(strict_types=1);

namespace App\Lead\Contract;

use DateTimeImmutable;

/**
 * Données d'entrée validées transmises pour enregistrer une demande.
 */
final readonly class LeadInput
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        public LeadSource $source,
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $company,
        public string $message,
        public ?string $serviceCode,
        public array $details,
        public DateTimeImmutable $consentAt,
        public string $locale,
    ) {
    }
}
