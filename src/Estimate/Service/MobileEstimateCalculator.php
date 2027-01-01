<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Estimate\Dto\MobileEstimateInput;
use App\Estimate\Dto\MobileEstimateResult;

/**
 * Calcule le budget et le délai d'une application uniquement en entiers, à l'identique du script client.
 */
final class MobileEstimateCalculator
{
    private const int ROUNDING = 50;
    private const int MIN_PERCENT = 94;
    private const int MAX_PERCENT = 108;
    private const int MIN_WEEKS = 3;

    public function __construct(private readonly MobileEstimateSettings $settings)
    {
    }

    public function calculate(MobileEstimateInput $rawInput, string $locale = 'fr'): MobileEstimateResult
    {
        $input = $rawInput->normalized();
        $tiers = $this->settings->tiers($locale);
        $tier = $tiers[$input->tier] ?? $tiers[MobileEstimateSettings::DEFAULT_TIER];
        $ideas = $this->settings->ideas($locale);
        $idea = $ideas[$input->idea] ?? $ideas[MobileEstimateSettings::DEFAULT_IDEA];
        $selected = array_intersect_key($this->settings->features($locale), array_flip($input->features));

        [$factor, $extraWeeks] = match (true) {
            $input->native => [MobileEstimateSettings::FACTOR_NATIVE, 3],
            $input->hasBothSystems() => [MobileEstimateSettings::FACTOR_SHARED, 0],
            default => [MobileEstimateSettings::FACTOR_SINGLE, -1],
        };

        // Montant en centimes, car les coefficients sont exprimés en centièmes.
        $cents = ($tier['priceHt'] + array_sum(array_column($selected, 'priceHt'))) * $factor
            + ($input->publish ? $this->settings->publicationPriceHt($locale) * 100 : 0);
        $weeks = max(self::MIN_WEEKS, $tier['weeks'] + intdiv(count($selected) * 6 + 5, 10) + $extraWeeks);

        return new MobileEstimateResult(
            input: $input,
            appName: $input->appName !== '' ? $input->appName : ($idea['application'] ?? ''),
            ideaName: $idea['nom'] ?? '',
            tierName: $tier['name'],
            featureNames: array_values(array_column($selected, 'name')),
            minHt: self::roundedShare($cents, self::MIN_PERCENT),
            maxHt: self::roundedShare($cents, self::MAX_PERCENT),
            minWeeks: $weeks,
            maxWeeks: $weeks + 2,
        );
    }

    private static function roundedShare(int $cents, int $percent): int
    {
        $step = self::ROUNDING * 10000;

        return intdiv($cents * $percent + intdiv($step, 2), $step) * self::ROUNDING;
    }
}
