<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Config\Config;
use App\Estimate\Dto\EstimateInput;
use App\Estimate\Dto\EstimateResult;

/**
 * Prépare les données initiales rendues côté serveur, la charge JSON du script et le JSON-LD de /simulateur.
 */
final class EstimatePageData
{
    public function __construct(
        private readonly EstimateSettings $settings,
        private readonly EstimateCalculator $calculator,
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
        private readonly Config $config,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(string $locale, ?string $requestedService): array
    {
        $services = $this->settings->services($locale);
        $options = $this->settings->options($locale);
        $plans = $this->settings->plans($locale);

        $serviceCode = ($requestedService !== null && in_array($requestedService, EstimateSettings::SERVICE_CODES, true))
            ? $requestedService
            : EstimateSettings::DEFAULT_SERVICE;
        $activeService = $services[$serviceCode];

        $initialInput = new EstimateInput(
            service: $serviceCode,
            tier: (int) $activeService['defaultTier'],
            elements: (int) $activeService['defaultElements'],
        );
        $initialResult = $this->calculator->calculate($initialInput, $locale);
        $examples = $this->buildExamples($locale);
        $faq = $this->buildFaq($locale);

        return [
            'services' => $services,
            'serviceCodes' => EstimateSettings::SERVICE_CODES,
            'options' => $options,
            'optionsByCode' => $this->indexOptions($options),
            'plans' => $plans,
            'initial' => $initialResult,
            'activeService' => $activeService,
            'initialElementsHint' => $this->formatElementsHint($initialResult, $activeService, $locale),
            'initialDelay' => $this->calculator->formatDelay($initialResult->minWeeks, $initialResult->maxWeeks, $locale),
            'initialSummary' => $this->formatSummary($initialResult, $locale),
            'examples' => $examples,
            'methodSteps' => $this->content->items('simulateur.methode.etapes', $locale),
            'faq' => $faq,
            'nextLinks' => $this->content->items('simulateur.suite.liens', $locale),
            'nextCardUrl' => $this->readLinkUrl($locale),
            'networkError' => $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)),
            'sceneTexts' => $this->content->section('simulateur', 'scenes', $locale),
            'clientPayload' => $this->buildClientPayload($services, $options, $plans, $locale),
            'structuredData' => $this->buildStructuredData($locale, $faq),
        ];
    }

    /** @param array<string, mixed> $service */
    public function formatElementsHint(EstimateResult $result, array $service, string $locale): string
    {
        if (!$service['hasElements']) {
            return '';
        }
        if ($result->extraElements > 0) {
            $tpl = $this->content->text(
                $service['feminine'] ? 'simulateur.devis.en_plus_fem' : 'simulateur.devis.en_plus_masc',
                $locale,
            );
            $price = EstimateCalculator::formatEuro($result->extraElements * $result->extraUnitPriceHt);

            return str_replace(
                ['{inc}', '{s}', '{ex}', '{prix}'],
                [(string) $result->includedElements, $result->includedElements > 1 ? 's' : '', (string) $result->extraElements, $price],
                $tpl,
            );
        }

        $unit = $result->includedElements > 1 ? (string) $service['unitPlur'] : (string) $service['unitSing'];

        return str_replace(
            ['{n}', '{unite}'],
            [(string) $result->includedElements, $unit],
            $this->content->text('simulateur.devis.sans_supplement', $locale),
        );
    }

    public function formatSummary(EstimateResult $result, string $locale): string
    {
        $names = array_map(static fn ($line): string => $line->label, $result->lines);

        return implode(', ', $names)
            . '. ' . EstimateCalculator::formatEuro($result->minHt)
            . ' ' . $this->content->text('simulateur.devis.a', $locale)
            . ' ' . EstimateCalculator::formatEuro($result->maxHt)
            . ' ' . $this->content->text('simulateur.devis.ht', $locale) . '.';
    }

    /** @return list<array<string, mixed>> */
    private function buildExamples(string $locale): array
    {
        $texts = $this->content->items('simulateur.exemples.liste', $locale);
        $aWord = $this->content->text('simulateur.devis.a', $locale);
        $examples = [];

        foreach (EstimateSettings::EXAMPLES_SPEC as $index => $spec) {
            $calc = $this->calculator->calculate(new EstimateInput(
                service: $spec['service'],
                tier: $spec['tier'],
                elements: $spec['elements'],
                options: $spec['options'],
            ), $locale);
            $row = $texts[$index] ?? [];
            $examples[] = [
                'index' => $index,
                'title' => (string) ($row['titre'] ?? ''),
                'detail' => (string) ($row['detail'] ?? ''),
                'price' => EstimateCalculator::formatEuro($calc->minHt) . ' ' . $aWord . ' ' . EstimateCalculator::formatEuro($calc->maxHt),
                'delay' => $this->calculator->formatDelay($calc->minWeeks, $calc->maxWeeks, $locale),
                'spec' => $spec,
            ];
        }

        return $examples;
    }

    /** @param list<array<string, mixed>> $options @return array<string, array<string, mixed>> */
    private function indexOptions(array $options): array
    {
        $map = [];
        foreach ($options as $opt) {
            $map[(string) $opt['code']] = $opt;
        }

        return $map;
    }

    /** @return list<array{question: string, answer: string}> */
    private function buildFaq(string $locale): array
    {
        $items = [];
        foreach ($this->content->items('simulateur.faq.questions', $locale) as $row) {
            $q = trim((string) ($row['question'] ?? ''));
            $a = trim((string) ($row['reponse'] ?? ''));
            if ($q !== '' && $a !== '') {
                $items[] = ['question' => $q, 'answer' => $a];
            }
        }

        return $items;
    }

    private const array CLIENT_LABEL_KEYS = [
        'ht' => 'simulateur.devis.ht', 'ttc' => 'simulateur.devis.ttc',
        'htLong' => 'simulateur.devis.ht_long', 'ttcLong' => 'simulateur.devis.ttc_long',
        'included' => 'simulateur.devis.compris', 'to' => 'simulateur.devis.a',
        'perMonth' => 'simulateur.devis.par_mois', 'perMonthShort' => 'simulateur.devis.mois_court',
        'noPlan' => 'simulateur.devis.sans_forfait', 'planPrefix' => 'simulateur.devis.suivi_ligne',
        'priorityLabel' => 'simulateur.devis.priorite_label', 'priorityOn' => 'simulateur.devis.priorite_actif',
        'priorityOff' => 'simulateur.devis.priorite_normal', 'delayOne' => 'simulateur.devis.environ_semaine',
        'delaySame' => 'simulateur.devis.environ_semaines', 'delayRange' => 'simulateur.devis.plage_semaines',
        'elementFallback' => 'simulateur.devis.ecran_fallback', 'noExtra' => 'simulateur.devis.sans_supplement',
        'extraFem' => 'simulateur.devis.en_plus_fem', 'extraMasc' => 'simulateur.devis.en_plus_masc',
        'pdfDone' => 'formulaires.confirmations.pdf_telecharge',
        'pdfSession' => 'formulaires.erreurs.session_expiree',
    ];

    /** @param array<string, array<string, mixed>> $services @param list<array<string, mixed>> $options @param list<array<string, mixed>> $plans @return array<string, mixed> */
    private function buildClientPayload(array $services, array $options, array $plans, string $locale): array
    {
        $labels = [];
        foreach (self::CLIENT_LABEL_KEYS as $jsKey => $contentKey) {
            $labels[$jsKey] = $this->content->text($contentKey, $locale);
        }
        $labels['pdfError'] = $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale));

        return ['services' => array_values($services), 'options' => $options, 'plans' => $plans, 'examples' => EstimateSettings::EXAMPLES_SPEC, 'labels' => $labels];
    }

    private function readLinkUrl(string $locale): string
    {
        $suite = $this->content->section('simulateur', 'suite', $locale);
        $url = is_array($suite['lien'] ?? null) ? trim((string) ($suite['lien']['url'] ?? '')) : '';

        return str_starts_with($url, '/') ? $url : '/simulateur-mobile';
    }

    /** @param list<array{question: string, answer: string}> $faq @return list<array<string, mixed>> */
    private function buildStructuredData(string $locale, array $faq): array
    {
        $baseUrl = rtrim($this->config->string('url', 'https://primevisionsolutions.fr'), '/');
        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('simulateur.ouverture.fil_accueil', $locale), 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('simulateur.ouverture.fil_page', $locale), 'item' => $baseUrl . '/simulateur'],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $this->content->text('simulateur.ouverture.fil_page', $locale),
                'description' => $this->content->text('simulateur.referencement.description', $locale),
                'url' => $baseUrl . '/simulateur',
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'All',
                'inLanguage' => $locale,
            ],
        ];

        if ($faq !== []) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ], $faq),
            ];
        }

        return $schemas;
    }
}
