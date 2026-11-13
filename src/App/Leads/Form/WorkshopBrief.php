<?php

declare(strict_types=1);

namespace App\Leads\Form;

/**
 * Synthèse d'une configuration réalisée dans un outil interactif (démo IA, configurateur, simulateur mobile).
 */
final class WorkshopBrief
{
    /**
     * @param array{0:string, 1:string, 2:string} $confirmation message de confirmation [fr, en, it]
     */
    public function __construct(
        public readonly string $ref,
        public readonly string $serviceCode,
        public readonly string $subject,
        public readonly string $summary,
        public readonly array $confirmation,
    ) {
    }
}
