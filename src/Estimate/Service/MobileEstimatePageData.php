<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Estimate\Dto\MobileEstimateInput;
use App\Estimate\Dto\MobileEstimateResult;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Prépare l'état initial rendu par le serveur, la configuration du script et le JSON-LD de /simulateur-mobile.
 */
final class MobileEstimatePageData
{
    private const array CLIENT_LABELS = [
        'nativeName' => 'natif_nom', 'nativeDetail' => 'natif_detail', 'nativeSummary' => 'natif_resume',
        'sharedName' => 'commun_nom', 'sharedDetail' => 'commun_detail', 'sharedSummary' => 'commun_resume',
        'iosName' => 'iphone_nom', 'androidName' => 'android_nom', 'singleDetail' => 'seul_detail',
        'publishOn' => 'publication_oui', 'publishOff' => 'publication_non',
        'to' => 'a', 'ht' => 'ht', 'delay' => 'delai', 'countOne' => 'compte_sing', 'countMany' => 'compte_plur',
        'oneSystem' => 'un_systeme', 'twoSystems' => 'deux_systemes',
    ];

    public function __construct(
        private readonly MobileEstimateSettings $settings,
        private readonly MobileEstimateCalculator $calculator,
        private readonly MobileEstimateFormatter $formatter,
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
        private readonly PageSchemasInterface $pageSchemas,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(string $locale): array
    {
        $initial = $this->calculator->calculate(new MobileEstimateInput(
            idea: MobileEstimateSettings::DEFAULT_IDEA,
            tier: MobileEstimateSettings::DEFAULT_TIER,
            features: MobileEstimateSettings::DEFAULT_FEATURES,
        ), $locale);
        $faq = $this->buildFaq($locale);

        return [
            'initial' => $initial,
            'ideas' => $this->settings->ideas($locale),
            'features' => $this->settings->features($locale),
            'tiers' => $this->settings->tiers($locale),
            'phoneTexts' => $this->content->section(MobileEstimateSettings::PAGE, 'telephone', $locale),
            'technique' => $this->formatter->technique($initial->input, $locale),
            'delay' => $this->formatter->delay($initial, $locale),
            'count' => $this->formatter->count($initial, $locale),
            'summary' => $this->formatter->summary($initial, $locale),
            'publishLabel' => str_replace('{prix}', EstimateCalculator::formatEuro($this->settings->publicationPriceHt($locale), $locale), $this->text('budget.publication_bouton', $locale)),
            'sharedPoints' => $this->content->items(MobileEstimateSettings::PAGE . '.comparaison.base_points', $locale),
            'nativePoints' => $this->content->items(MobileEstimateSettings::PAGE . '.comparaison.natif_points', $locale),
            'steps' => $this->content->items(MobileEstimateSettings::PAGE . '.prototype.etapes', $locale),
            'faq' => $faq,
            'nextLinks' => $this->content->items(MobileEstimateSettings::PAGE . '.suite.liens', $locale),
            'nextCardUrl' => $this->readCardUrl($locale),
            'networkError' => $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)),
            'clientPayload' => $this->buildClientPayload($initial, $locale),
            'structuredData' => $this->buildStructuredData($locale, $faq),
        ];
    }

    /** @return array<string, mixed> */
    private function buildClientPayload(MobileEstimateResult $initial, string $locale): array
    {
        $ideas = [];
        foreach ($this->settings->ideas($locale) as $code => $texts) {
            $ideas[] = ['code' => $code, 'name' => $texts['nom'] ?? '', 'app' => $texts['application'] ?? '', 'notification' => $texts['notification'] ?? '', 'preset' => MobileEstimateSettings::IDEAS[$code]];
        }
        $labels = [];
        foreach (self::CLIENT_LABELS as $jsKey => $field) {
            $labels[$jsKey] = $this->text('budget.' . $field, $locale);
        }

        return [
            'ideas' => $ideas,
            'features' => array_map(static fn (array $f): array => ['code' => $f['code'], 'name' => $f['name'], 'priceHt' => $f['priceHt']], array_values($this->settings->features($locale))),
            'tiers' => array_values($this->settings->tiers($locale)),
            'publishHt' => $this->settings->publicationPriceHt($locale),
            'factors' => ['native' => MobileEstimateSettings::FACTOR_NATIVE, 'shared' => MobileEstimateSettings::FACTOR_SHARED, 'single' => MobileEstimateSettings::FACTOR_SINGLE],
            'defaults' => ['idea' => $initial->input->idea, 'tier' => $initial->input->tier, 'features' => $initial->input->features, 'color' => $initial->input->color],
            'labels' => $labels,
        ];
    }

    /** @return list<array{question: string, answer: string}> */
    private function buildFaq(string $locale): array
    {
        $items = [];
        foreach ($this->content->items(MobileEstimateSettings::PAGE . '.faq.questions', $locale) as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['reponse'] ?? ''));
            if ($question !== '' && $answer !== '') {
                $items[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $items;
    }

    private function readCardUrl(string $locale): string
    {
        $section = $this->content->section(MobileEstimateSettings::PAGE, 'suite', $locale);
        $url = is_array($section['lien'] ?? null) ? trim((string) ($section['lien']['url'] ?? '')) : '';

        return str_starts_with($url, '/') ? $url : '/simulateur';
    }

    /**
     * @param list<array{question: string, answer: string}> $faq
     * @return array<string, mixed>
     */
    private function buildStructuredData(string $locale, array $faq): array
    {
        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs('/simulateur-mobile', [
                ['name' => $this->text('ouverture.fil_accueil', $locale), 'path' => '/'],
                ['name' => $this->text('ouverture.fil_simulateur', $locale), 'path' => '/simulateur'],
                ['name' => $this->text('ouverture.fil_page', $locale), 'path' => '/simulateur-mobile'],
            ]),
            $this->pageSchemas->webApplication(
                '/simulateur-mobile',
                $this->text('ouverture.titre', $locale),
                $this->text('referencement.description', $locale),
                'BusinessApplication',
            ),
            $this->pageSchemas->faq('/simulateur-mobile', $faq, 'answer'),
        );
    }

    private function text(string $path, string $locale): string
    {
        return $this->content->text(MobileEstimateSettings::PAGE . '.' . $path, $locale);
    }
}
