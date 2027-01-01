<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Config\Config;

/**
 * Prépare l'état initial, la configuration du script et le JSON-LD de /configurateur-style.
 */
final class StylePageData
{
    public function __construct(
        private readonly StyleSettings $settings,
        private readonly StyleSummary $summary,
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
        private readonly Config $config,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(string $locale): array
    {
        $initial = StyleSettings::defaultChoice();
        $faq = $this->buildFaq($locale);

        return [
            'initial' => $initial,
            'activities' => $this->settings->activities($locale),
            'moods' => $this->settings->moods($locale),
            'colors' => $this->settings->colors($locale),
            'characters' => $this->settings->characters($locale),
            'layouts' => $this->settings->layouts($locale),
            'contents' => $this->settings->contents($locale),
            'projectTypes' => $this->settings->projectTypes($locale),
            'stepNames' => $this->stepNames($locale),
            'numberLabel' => $this->text('questions.numero', $locale),
            'summary' => $this->summary->sentence($initial, $locale),
            'steps' => $this->content->items(StyleSettings::PAGE . '.methode.etapes', $locale),
            'faq' => $faq,
            'nextLinks' => $this->content->items(StyleSettings::PAGE . '.suite.liens', $locale),
            'nextCardUrl' => $this->readCardUrl($locale),
            'networkError' => $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)),
            'clientPayload' => $this->buildClientPayload($locale),
            'structuredData' => $this->buildStructuredData($locale, $faq),
        ];
    }

    /** @return array<string, string> Question => nom court affiché dans la progression. */
    private function stepNames(string $locale): array
    {
        $names = [];
        foreach (['activite', 'ambiance', 'couleur', 'caractere', 'mise_en_page', 'contenus'] as $code) {
            $names[$code] = $this->text('questions.' . $code . '_etape', $locale);
        }

        return $names;
    }

    /** @return array<string, mixed> */
    private function buildClientPayload(string $locale): array
    {
        $initial = StyleSettings::defaultChoice();

        return [
            'activities' => $this->settings->activities($locale),
            'suggestedColors' => StyleSettings::ACTIVITIES,
            'names' => [
                'mood' => array_map(static fn (array $row): string => $row['name'], $this->settings->moods($locale)),
                'color' => array_map(static fn (array $row): string => $row['name'], $this->settings->colors($locale)),
                'character' => array_map(static fn (array $row): string => $row['name'], $this->settings->characters($locale)),
                'layout' => array_map(static fn (array $row): string => $row['name'], $this->settings->layouts($locale)),
                'contents' => array_map(static fn (array $row): string => $row['name'], $this->settings->contents($locale)),
            ],
            'presets' => StyleSettings::PRESETS,
            'defaults' => ['activity' => $initial->activity, 'mood' => $initial->mood, 'color' => $initial->color, 'character' => $initial->character, 'layout' => $initial->layout],
            'labels' => [
                'summary' => $this->text('demande.resume', $locale),
                'summaryNone' => $this->text('demande.resume_simple', $locale),
                'contentsNone' => $this->text('resultat.contenus_aucun', $locale),
                'contentsOne' => $this->text('resultat.contenus_sing', $locale),
                'contentsMany' => $this->text('resultat.contenus_plur', $locale),
                'address' => $this->text('apercu.adresse', $locale),
                'addressDefault' => $this->text('apercu.adresse_defaut', $locale),
            ],
        ];
    }

    /** @return list<array{question: string, answer: string}> */
    private function buildFaq(string $locale): array
    {
        $items = [];
        foreach ($this->content->items(StyleSettings::PAGE . '.faq.questions', $locale) as $row) {
            $question = trim($this->tokens->replace((string) ($row['question'] ?? '')));
            $answer = trim($this->tokens->replace((string) ($row['reponse'] ?? '')));
            if ($question !== '' && $answer !== '') {
                $items[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $items;
    }

    private function readCardUrl(string $locale): string
    {
        $section = $this->content->section(StyleSettings::PAGE, 'suite', $locale);
        $url = is_array($section['lien'] ?? null) ? trim((string) ($section['lien']['url'] ?? '')) : '';

        return str_starts_with($url, '/') ? $url : '/simulateur';
    }

    /**
     * @param list<array{question: string, answer: string}> $faq
     * @return list<array<string, mixed>>
     */
    private function buildStructuredData(string $locale, array $faq): array
    {
        $baseUrl = rtrim($this->config->string('url', 'https://primevisionsolutions.fr'), '/');
        $schemas = [
            ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $this->text('ouverture.fil_accueil', $locale), 'item' => $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $this->text('ouverture.fil_page', $locale), 'item' => $baseUrl . '/configurateur-style'],
            ]],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $this->text('ouverture.fil_page', $locale),
                'description' => $this->text('referencement.description', $locale),
                'url' => $baseUrl . '/configurateur-style',
                'applicationCategory' => 'DesignApplication',
                'operatingSystem' => 'All',
                'inLanguage' => $locale,
            ],
        ];
        if ($faq !== []) {
            $schemas[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(
                static fn (array $item): array => ['@type' => 'Question', 'name' => $item['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']]],
                $faq,
            )];
        }

        return $schemas;
    }

    private function text(string $path, string $locale): string
    {
        return $this->content->text(StyleSettings::PAGE . '.' . $path, $locale);
    }
}
