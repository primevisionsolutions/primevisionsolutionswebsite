<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Shared\Text\MoneyFormatter;
use App\Estimate\Dto\EstimateInput;
use App\Estimate\Dto\EstimateLine;
use App\Estimate\Dto\EstimateResult;

/**
 * Calcule la fourchette budgétaire et les délais uniquement en entiers, à l'identique du script client.
 */
final class EstimateCalculator
{
    public function __construct(
        private readonly EstimateSettings $settings,
        private readonly ContentReaderInterface $content,
    ) {
    }

    public function calculate(EstimateInput $rawInput, string $locale = 'fr'): EstimateResult
    {
        $serviceCode = in_array($rawInput->service, EstimateSettings::SERVICE_CODES, true)
            ? $rawInput->service
            : EstimateSettings::DEFAULT_SERVICE;
        $service = $this->settings->service($serviceCode, $locale);
        $tiers = $service['tiers'];
        $tierIndex = max(0, min(count($tiers) - 1, $rawInput->tier));
        $tier = $tiers[$tierIndex];

        $elements = $service['hasElements']
            ? max((int) $service['minElements'], min((int) $service['maxElements'], $rawInput->elements))
            : 1;
        $includedElements = (int) $tier['included'];
        $extraElements = $service['hasElements'] ? max(0, $elements - $includedElements) : 0;

        $allOptions = $this->settings->options($locale);
        $selectedOptions = $this->normalizeOptions($rawInput->options, $serviceCode, $allOptions);
        $plan = $this->resolvePlan($rawInput->plan, $locale);

        $input = new EstimateInput(
            service: $serviceCode,
            tier: $tierIndex,
            elements: $elements,
            options: $selectedOptions,
            plan: $plan['code'],
            priority: $rawInput->priority,
            ttc: $rawInput->ttc,
        );

        $calc = $this->computeTotals($service, $tier, $extraElements, $allOptions, $selectedOptions, $rawInput->priority, $locale);
        $base = $this->computeTotals($service, $tier, $extraElements, $allOptions, $selectedOptions, false, $locale);

        $lines = $calc['lines'];
        if ($plan['priceHt'] > 0) {
            $prefix = $this->content->text('simulateur.devis.suivi_ligne', $locale);
            $lines[] = new EstimateLine($prefix . ' ' . $plan['name'], $plan['priceHt'], $plan['priceHt'], false, true);
        }

        return new EstimateResult(
            input: $input,
            serviceName: (string) $service['name'],
            tierName: (string) $tier['name'],
            tierDetail: (string) $tier['detail'],
            includedElements: $includedElements,
            extraElements: $extraElements,
            extraUnitPriceHt: (int) $service['unitPriceHt'],
            minHt: $calc['minHt'],
            maxHt: $calc['maxHt'],
            minWeeks: $calc['minWeeks'],
            maxWeeks: $calc['maxWeeks'],
            baseMaxWeeks: $base['maxWeeks'],
            lines: $lines,
            includedItems: $service['includedItems'],
            planCode: $plan['code'],
            planName: $plan['name'],
            planMonthlyHt: $plan['priceHt'],
        );
    }

    /**
     * Arrondit un entier à la dizaine la plus proche (demi-dizaine vers le haut).
     */
    public static function round10(int $amount): int
    {
        return intdiv($amount + 5, 10) * 10;
    }

    public static function formatEuro(int $amount, string $locale = 'fr'): string
    {
        return MoneyFormatter::euro($amount, $locale);
    }

    public function formatDelay(int $minWeeks, int $maxWeeks, string $locale = 'fr'): string
    {
        if ($minWeeks === $maxWeeks) {
            $tpl = $this->content->text(
                $minWeeks > 1 ? 'simulateur.devis.environ_semaines' : 'simulateur.devis.environ_semaine',
                $locale,
            );

            return str_replace('{n}', (string) $minWeeks, $tpl);
        }

        $tpl = $this->content->text('simulateur.devis.plage_semaines', $locale);

        return str_replace(['{a}', '{b}'], [(string) $minWeeks, (string) $maxWeeks], $tpl);
    }

    /**
     * @param array<string, mixed> $service
     * @param array{name: string, detail: string, minHt: int, maxHt: int, included: int, minWeeks: int, maxWeeks: int} $tier
     * @param list<array{code: string, name: string, minHt: int, maxHt: int, weeks: int, services: list<string>, included: list<string>}> $allOptions
     * @param list<string> $selectedOptions
     * @return array{minHt: int, maxHt: int, minWeeks: int, maxWeeks: int, lines: list<EstimateLine>}
     */
    private function computeTotals(
        array $service,
        array $tier,
        int $extraElements,
        array $allOptions,
        array $selectedOptions,
        bool $priority,
        string $locale,
    ): array {
        $acc = [
            'min' => $tier['minHt'],
            'max' => $tier['maxHt'],
            'w' => $tier['minWeeks'],
            'wMax' => $tier['maxWeeks'],
            'lines' => [new EstimateLine($service['name'] . ', ' . $tier['name'], $tier['minHt'], $tier['maxHt'])],
        ];

        $this->appendExtraElements($acc, $service, $extraElements);
        $this->appendOptions($acc, (string) $service['code'], $allOptions, $selectedOptions);
        if ($priority) {
            $this->applyPriority($acc, $locale);
        }

        $min = self::round10($acc['min']);
        $max = max($min + 150, self::round10($acc['max']));

        return ['minHt' => $min, 'maxHt' => $max, 'minWeeks' => $acc['w'], 'maxWeeks' => $acc['wMax'], 'lines' => $acc['lines']];
    }

    /**
     * @param array{min: int, max: int, w: int, wMax: int, lines: list<EstimateLine>} $acc
     * @param array<string, mixed> $service
     */
    private function appendExtraElements(array &$acc, array $service, int $extraElements): void
    {
        if (!$service['hasElements'] || $extraElements <= 0) {
            return;
        }
        $extraMin = $extraElements * (int) $service['unitPriceHt'];
        $extraMax = intdiv($extraMin * 125 + 500, 1000) * 10;
        $unit = $extraElements > 1 ? (string) $service['unitPlur'] : (string) $service['unitSing'];
        $acc['min'] += $extraMin;
        $acc['max'] += $extraMax;
        $acc['w'] += $extraElements >= 6 ? 1 : 0;
        $acc['wMax'] += $extraElements >= 6 ? 2 : ($extraElements >= 3 ? 1 : 0);
        $acc['lines'][] = new EstimateLine("+\u{00A0}{$extraElements}\u{00A0}{$unit}", $extraMin, $extraMax);
    }

    /**
     * @param array{min: int, max: int, w: int, wMax: int, lines: list<EstimateLine>} $acc
     * @param list<array{code: string, name: string, minHt: int, maxHt: int, weeks: int, services: list<string>, included: list<string>}> $allOptions
     * @param list<string> $selectedOptions
     */
    private function appendOptions(array &$acc, string $serviceCode, array $allOptions, array $selectedOptions): void
    {
        $q = 0;
        foreach ($allOptions as $opt) {
            if (!in_array($serviceCode, $opt['services'], true)) {
                continue;
            }
            if (in_array($serviceCode, $opt['included'], true)) {
                $acc['lines'][] = new EstimateLine($opt['name'], 0, 0, true);
                continue;
            }
            if (!in_array($opt['code'], $selectedOptions, true)) {
                continue;
            }
            $acc['min'] += $opt['minHt'];
            $acc['max'] += $opt['maxHt'];
            $q += $opt['weeks'];
            $acc['lines'][] = new EstimateLine($opt['name'], $opt['minHt'], $opt['maxHt']);
        }
        if ($q > 0) {
            $acc['w'] += intdiv($q, 2);
            $acc['wMax'] += $q;
        }
    }

    /**
     * @param array{min: int, max: int, w: int, wMax: int, lines: list<EstimateLine>} $acc
     */
    private function applyPriority(array &$acc, string $locale): void
    {
        $pMin = intdiv($acc['min'] * 15 + 500, 1000) * 10;
        $pMax = intdiv($acc['max'] * 15 + 500, 1000) * 10;
        $acc['min'] += $pMin;
        $acc['max'] += $pMax;
        $acc['w'] = max(1, intdiv($acc['w'] * 3, 4));
        $acc['wMax'] = max($acc['w'], intdiv($acc['wMax'] * 3 + 3, 4));
        $acc['lines'][] = new EstimateLine($this->content->text('simulateur.devis.priorite_label', $locale), $pMin, $pMax);
    }

    /**
     * @param list<string> $rawOptions
     * @param list<array{code: string, name: string, minHt: int, maxHt: int, weeks: int, services: list<string>, included: list<string>}> $allOptions
     * @return list<string>
     */
    private function normalizeOptions(array $rawOptions, string $serviceCode, array $allOptions): array
    {
        $valid = [];
        foreach ($allOptions as $opt) {
            if (
                in_array($opt['code'], $rawOptions, true)
                && in_array($serviceCode, $opt['services'], true)
                && !in_array($serviceCode, $opt['included'], true)
            ) {
                $valid[] = $opt['code'];
            }
        }

        return $valid;
    }

    /**
     * @return array{code: string, name: string, priceHt: int, description: string}
     */
    private function resolvePlan(string $planCode, string $locale): array
    {
        $plans = $this->settings->plans($locale);
        foreach ($plans as $plan) {
            if ($plan['code'] === $planCode) {
                return $plan;
            }
        }

        return $plans[0];
    }
}
