<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Regroupe la fourchette HT, les délais, les lignes et les choix normalisés d'un calcul.
 */
final readonly class EstimateResult
{
    /**
     * @param list<EstimateLine> $lines
     * @param list<string> $includedItems
     */
    public function __construct(
        public EstimateInput $input,
        public string $serviceName,
        public string $tierName,
        public string $tierDetail,
        public int $includedElements,
        public int $extraElements,
        public int $extraUnitPriceHt,
        public int $minHt,
        public int $maxHt,
        public int $minWeeks,
        public int $maxWeeks,
        public int $baseMaxWeeks,
        public array $lines,
        public array $includedItems,
        public string $planCode,
        public string $planName,
        public int $planMonthlyHt,
    ) {
    }

    /**
     * Calcule un montant TTC entier arrondi à l'euro, pour l'affichage uniquement.
     */
    public static function toTtc(int $amountHt): int
    {
        return intdiv($amountHt * 120 + 50, 100);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDetailsArray(): array
    {
        return [
            'service' => $this->input->service,
            'tier' => $this->input->tier,
            'elements' => $this->input->elements,
            'options' => $this->input->options,
            'plan' => $this->planCode,
            'priority' => $this->input->priority,
            'display' => $this->input->ttc ? 'ttc' : 'ht',
            'min_ht' => $this->minHt,
            'max_ht' => $this->maxHt,
            'min_weeks' => $this->minWeeks,
            'max_weeks' => $this->maxWeeks,
        ];
    }
}
