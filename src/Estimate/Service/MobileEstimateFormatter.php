<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Estimate\Dto\MobileEstimateInput;
use App\Estimate\Dto\MobileEstimateResult;

/**
 * Met en phrases le résultat du simulateur mobile : technique, délai, fonctions et récapitulatif.
 */
final class MobileEstimateFormatter
{
    public function __construct(private readonly ContentReaderInterface $content)
    {
    }

    /** @return array{name: string, detail: string, summary: string} */
    public function technique(MobileEstimateInput $input, string $locale): array
    {
        return match (true) {
            $input->native => ['name' => $this->text('natif_nom', $locale), 'detail' => $this->text('natif_detail', $locale), 'summary' => $this->text('natif_resume', $locale)],
            $input->hasBothSystems() => ['name' => $this->text('commun_nom', $locale), 'detail' => $this->text('commun_detail', $locale), 'summary' => $this->text('commun_resume', $locale)],
            default => [
                'name' => $this->text($input->ios ? 'iphone_nom' : 'android_nom', $locale),
                'detail' => $this->text('seul_detail', $locale),
                'summary' => $this->text($input->ios ? 'iphone_nom' : 'android_nom', $locale),
            ],
        };
    }

    public function delay(MobileEstimateResult $result, string $locale): string
    {
        return strtr($this->text('delai', $locale), ['{min}' => (string) $result->minWeeks, '{max}' => (string) $result->maxWeeks]);
    }

    public function count(MobileEstimateResult $result, string $locale): string
    {
        $count = count($result->featureNames);

        return strtr($this->text($count > 1 ? 'compte_plur' : 'compte_sing', $locale), [
            '{n}' => (string) $count,
            '{systemes}' => $this->text($result->input->hasBothSystems() ? 'deux_systemes' : 'un_systeme', $locale),
        ]);
    }

    public function range(MobileEstimateResult $result, string $locale): string
    {
        return EstimateCalculator::formatEuro($result->minHt, $locale) . ' ' . $this->text('a', $locale) . ' ' . EstimateCalculator::formatEuro($result->maxHt, $locale);
    }

    public function summary(MobileEstimateResult $result, string $locale): string
    {
        $features = $result->featureNames !== [] ? implode(', ', $result->featureNames) . '. ' : '';

        return $result->appName . ', ' . mb_strtolower($result->ideaName, 'UTF-8') . '. '
            . $result->tierName . ', ' . $this->technique($result->input, $locale)['summary'] . '. '
            . $features . $this->range($result, $locale) . ' ' . $this->text('ht', $locale) . '.';
    }

    private function text(string $field, string $locale): string
    {
        return $this->content->text(MobileEstimateSettings::PAGE . '.budget.' . $field, $locale);
    }
}
