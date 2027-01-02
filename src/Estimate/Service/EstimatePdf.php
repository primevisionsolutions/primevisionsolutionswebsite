<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Estimate\Dto\EstimateResult;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Pdf\PdfRenderer;
use App\Shared\Text\ParisDate;

/**
 * Génère le PDF récapitulatif d'une estimation de budget calculée par le serveur.
 */
final class EstimatePdf
{
    public function __construct(
        private readonly PdfRenderer $renderer,
        private readonly EstimateSettings $settings,
        private readonly EstimateCalculator $calculator,
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $siteSettings,
        private readonly ParisDate $dates,
    ) {
    }

    /**
     * @return array{filename: string, bytes: string}
     */
    public function generate(EstimateResult $result, string $locale): array
    {
        $nowUtc = $this->dates->nowUtc();
        $service = $this->settings->service($result->input->service, $locale);
        $elementsLabel = $this->formatElementsLabel($result, $service);
        $includedLabel = $this->content->text('simulateur.devis.compris', $locale);
        $monthShort = $this->content->text('simulateur.devis.mois_court', $locale);
        $monthLong = $this->content->text('simulateur.devis.par_mois', $locale);

        $lines = [];
        foreach ($result->lines as $line) {
            if ($line->included || $line->minHt === 0) {
                $amount = $includedLabel;
            } elseif ($line->monthly) {
                $amount = EstimateCalculator::formatEuro($line->minHt, $locale) . $monthShort;
            } else {
                $amount = EstimateCalculator::formatEuro($line->minHt, $locale);
            }
            $lines[] = ['label' => $line->label, 'amount' => $amount];
        }

        $planLabel = $result->planMonthlyHt > 0
            ? $result->planName . ', ' . EstimateCalculator::formatEuro($result->planMonthlyHt, $locale) . ' ' . $monthLong
            : $this->content->text('simulateur.devis.sans_forfait', $locale);

        $bytes = $this->renderer->render(
            template: 'pdf/estimate',
            data: [
                'lang' => $locale,
                'headerTitle' => $this->content->text('simulateur.pdf.titre', $locale),
                'dateLabel' => $this->dates->toLocalizedDate($nowUtc, $locale),
                'serviceLine' => $result->serviceName . ', ' . $result->tierName,
                'elementsLabel' => $elementsLabel,
                'betweenLabel' => $this->content->text('simulateur.devis.entre', $locale),
                'andLabel' => $this->content->text('simulateur.devis.et', $locale),
                'toLabel' => $this->content->text('simulateur.devis.a', $locale),
                'htMin' => EstimateCalculator::formatEuro($result->minHt, $locale),
                'htMax' => EstimateCalculator::formatEuro($result->maxHt, $locale),
                'htLabel' => $this->content->text('simulateur.devis.ht_long', $locale),
                'ttcMin' => EstimateCalculator::formatEuro(EstimateResult::toTtc($result->minHt), $locale),
                'ttcMax' => EstimateCalculator::formatEuro(EstimateResult::toTtc($result->maxHt), $locale),
                'ttcLabel' => $this->content->text('simulateur.devis.ttc_long', $locale),
                'delayTitle' => $this->content->text('simulateur.devis.delai', $locale),
                'delayLabel' => $this->calculator->formatDelay($result->minWeeks, $result->maxWeeks, $locale),
                'planTitle' => $this->content->text('simulateur.devis.suivi', $locale),
                'planLabel' => $planLabel,
                'detailTitle' => $this->content->text('simulateur.pdf.detail_titre', $locale),
                'lines' => $lines,
                'includedTitle' => $this->content->text('simulateur.pdf.compris_titre', $locale),
                'includedItems' => $result->includedItems,
                'closingNote' => $this->content->text('simulateur.pdf.mention_fin', $locale),
                'brandName' => $this->content->text('simulateur.pdf.marque', $locale),
                'phone' => (string) $this->siteSettings->get(SettingKey::ContactPhone),
                'email' => (string) $this->siteSettings->get(SettingKey::ContactEmail),
                'street' => (string) $this->siteSettings->get(SettingKey::ContactStreet),
                'city' => (string) $this->siteSettings->get(SettingKey::ContactCity),
            ],
            requestPath: '/simulateur-pdf',
        );

        $prefix = strtolower(trim($locale)) === 'en' ? 'estimate-prime-vision-solutions-' : 'estimation-prime-vision-solutions-';

        return [
            'filename' => $prefix . $this->dates->toIsoDate($nowUtc) . '.pdf',
            'bytes' => $bytes,
        ];
    }

    /**
     * @param array<string, mixed> $service
     */
    private function formatElementsLabel(EstimateResult $result, array $service): string
    {
        if (!$service['hasElements']) {
            return '';
        }
        $n = $result->input->elements;
        $unit = $n > 1 ? (string) $service['unitPlur'] : (string) $service['unitSing'];

        return $n . "\u{00A0}" . $unit;
    }
}
