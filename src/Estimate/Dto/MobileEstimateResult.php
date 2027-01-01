<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Regroupe la fourchette HT, le délai et les libellés d'une application estimée.
 */
final readonly class MobileEstimateResult
{
    /**
     * @param list<string> $featureNames
     */
    public function __construct(
        public MobileEstimateInput $input,
        public string $appName,
        public string $ideaName,
        public string $tierName,
        public array $featureNames,
        public int $minHt,
        public int $maxHt,
        public int $minWeeks,
        public int $maxWeeks,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toDetailsArray(): array
    {
        return [
            'application' => $this->appName,
            'idea' => $this->input->idea,
            'tier' => $this->input->tier,
            'features' => $this->input->features,
            'ios' => $this->input->ios,
            'android' => $this->input->android,
            'native' => $this->input->native,
            'publish' => $this->input->publish,
            'color' => $this->input->color,
            'dark' => $this->input->dark,
            'min_ht' => $this->minHt,
            'max_ht' => $this->maxHt,
            'min_weeks' => $this->minWeeks,
            'max_weeks' => $this->maxWeeks,
        ];
    }
}
