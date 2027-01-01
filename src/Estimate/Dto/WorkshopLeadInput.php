<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Sélection relue et recalculée par le serveur, prête à être jointe à une demande de devis.
 */
final readonly class WorkshopLeadInput
{
    /**
     * @param array<string, mixed> $details
     * @param list<string> $summary Lignes du résumé lues par l'agence.
     */
    public function __construct(
        public string $serviceCode,
        public array $details,
        public array $summary,
        public string $noteLabel,
    ) {
    }
}
