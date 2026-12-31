<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Catalog\Contract\ServicePageInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;

/**
 * Affiche les pages publiques de services à partir du catalogue et du contenu modifiable.
 */
final class ServiceController
{
    public function __construct(
        private readonly ServicePageInterface $servicePages,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly Config $config,
    ) {
    }

    public function show(Request $request): Response
    {
        $slug = trim($request->path(), '/');
        $page = $this->servicePages->findBySlug($slug);
        if ($page === null) {
            return Response::html('', 404);
        }

        $contentPage = $page['contentPage'];
        $plans = $this->servicePages->plansForService($page['code']);
        $faqItems = $this->content->items($contentPage . '.questions.liste');
        $currentPath = '/' . $page['slug'];

        $html = $this->views->create($request)->render($page['template'], [
            'currentPath' => $currentPath,
            'serviceCode' => $page['code'],
            'serviceSlug' => $page['slug'],
            'contentPage' => $contentPage,
            'title' => $this->content->text($contentPage . '.referencement.titre'),
            'description' => $this->content->text($contentPage . '.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/service.css', $page['stylesheet']],
            'plans' => $plans,
            'faqItems' => $faqItems,
            'leadTitleWithDot' => $page['leadTitleWithDot'],
            'links' => $this->loadLinks($contentPage, $page['links']),
            'structuredData' => $this->buildStructuredData($currentPath, $contentPage, $plans, $faqItems),
        ]);

        return Response::html($html);
    }

    /**
     * @param array{single: array<string, array{0: string, 1: string, 2: string, 3: string}>, groups: array<string, array{0: string, 1: string, 2: array<int, array{0: string, 1: string}>}>} $linkDefinitions
     * @return array<string, mixed>
     */
    private function loadLinks(string $contentPage, array $linkDefinitions): array
    {
        $sections = [];
        $loadSection = function (string $name) use ($contentPage, &$sections): array {
            if (!isset($sections[$name])) {
                $sections[$name] = $this->content->section($contentPage, $name);
            }

            return $sections[$name];
        };

        $links = [];
        foreach ($linkDefinitions['single'] as $key => [$section, $field, $fallbackUrl, $fallbackLabel]) {
            $data = $loadSection($section);
            $links[$key] = $this->extractLink($data[$field] ?? null, $fallbackUrl, $fallbackLabel);
        }
        foreach ($linkDefinitions['groups'] as $key => [$section, $prefix, $defaults]) {
            $links[$key] = $this->loadLinkGroup($loadSection($section), $prefix, $defaults);
        }

        return $links;
    }

    /**
     * @param array<string, mixed> $section
     * @param array<int, array{0: string, 1: string}> $defaults
     * @return list<array{label: string, url: string}>
     */
    private function loadLinkGroup(array $section, string $prefix, array $defaults): array
    {
        $items = [];
        foreach ($defaults as $index => [$url, $label]) {
            $items[] = $this->extractLink($section[$prefix . $index] ?? null, $url, $label);
        }

        return $items;
    }

    /**
     * @param list<array{code: string, price: int, formattedPrice: string, isMonthly: bool, isHighlighted: bool, name: string, tagline: string, delay: string, features: list<string>}> $plans
     * @param list<array<string, mixed>> $faqItems
     * @return array<string, mixed>
     */
    private function buildStructuredData(string $currentPath, string $contentPage, array $plans, array $faqItems): array
    {
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . $currentPath;

        $graph = [
            $this->breadcrumbSchema($baseUrl, $pageUrl, $contentPage),
            $this->serviceSchema($pageUrl, $contentPage, $plans),
        ];
        $entities = $this->faqEntities($faqItems);
        if ($entities !== []) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $pageUrl . '#faq', 'mainEntity' => $entities];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @return array<string, mixed>
     */
    private function breadcrumbSchema(string $baseUrl, string $pageUrl, string $contentPage): array
    {
        return [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text($contentPage . '.ouverture.fil_accueil'), 'item' => $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text($contentPage . '.ouverture.fil_services'), 'item' => $baseUrl . '/services'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $this->content->text($contentPage . '.ouverture.fil_courant'), 'item' => $pageUrl],
            ],
        ];
    }

    /**
     * @param list<array{code: string, price: int, formattedPrice: string, isMonthly: bool, isHighlighted: bool, name: string, tagline: string, delay: string, features: list<string>}> $plans
     * @return array<string, mixed>
     */
    private function serviceSchema(string $pageUrl, string $contentPage, array $plans): array
    {
        $schema = [
            '@type' => 'Service',
            '@id' => $pageUrl . '#service',
            'name' => $this->content->text($contentPage . '.ouverture.fil_courant'),
            'description' => $this->content->text($contentPage . '.ouverture.introduction'),
            'provider' => ['@type' => 'Organization', 'name' => 'Prime Vision Solutions'],
            'url' => $pageUrl,
        ];
        if ($plans === []) {
            return $schema;
        }

        $prices = array_column($plans, 'price');
        $offers = [];
        foreach ($plans as $plan) {
            $offers[] = [
                '@type' => 'Offer',
                'name' => $plan['name'],
                'description' => $plan['tagline'],
                'price' => $plan['price'],
                'priceCurrency' => 'EUR',
            ];
        }
        $schema['offers'] = [
            '@type' => 'AggregateOffer',
            'lowPrice' => min($prices),
            'highPrice' => max($prices),
            'priceCurrency' => 'EUR',
            'offerCount' => count($offers),
            'offers' => $offers,
        ];

        return $schema;
    }

    /**
     * @param list<array<string, mixed>> $faqItems
     * @return list<array<string, mixed>>
     */
    private function faqEntities(array $faqItems): array
    {
        $entities = [];
        foreach ($faqItems as $item) {
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim((string) ($item['reponse'] ?? ''));
            if ($question !== '' && $answer !== '') {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                ];
            }
        }

        return $entities;
    }

    /**
     * @return array{label: string, url: string}
     */
    private function extractLink(mixed $raw, string $fallbackUrl, string $fallbackLabel): array
    {
        if (!is_array($raw)) {
            return ['label' => $fallbackLabel, 'url' => $fallbackUrl];
        }
        $label = trim((string) ($raw['label'] ?? ''));

        return [
            'label' => $label !== '' ? $label : $fallbackLabel,
            'url' => SafeUrl::sanitize(is_string($raw['url'] ?? null) ? $raw['url'] : null, allowAnchor: true) ?? $fallbackUrl,
        ];
    }
}
