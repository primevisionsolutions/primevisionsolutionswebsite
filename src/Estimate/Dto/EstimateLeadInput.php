<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Transporte les données validées d'une demande de devis issue du simulateur.
 */
final readonly class EstimateLeadInput
{
    public function __construct(
        public EstimateInput $estimate,
        public string $name,
        public string $email,
        public string $company,
        public string $phone,
        public string $note,
    ) {
    }
}
