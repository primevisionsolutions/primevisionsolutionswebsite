<?php

declare(strict_types=1);

namespace App\SiteAudit\Dto;

/**
 * Résultat d'un critère individuel prêt pour le rapport signé et l'affichage.
 */
final readonly class AuditedCheck
{
    public function __construct(
        public string $code,
        public string $pillar,
        public int $points,
        public int $max,
        public string $value,
    ) {
    }

    /**
     * @return array{code: string, pillar: string, points: int, max: int, value: string}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'pillar' => $this->pillar,
            'points' => $this->points,
            'max' => $this->max,
            'value' => $this->value,
        ];
    }
}
