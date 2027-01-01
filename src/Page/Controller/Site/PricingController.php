<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Catalog\Contract\PlanDirectoryInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;

/**
 * Affiche la page publique des tarifs : toutes les formules du catalogue et leurs données structurées.
 */
final class PricingController
{
    private const string PATH = '/tarifs';

    public function __construct(
        private readonly PlanDirectoryInterface $plans,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly Config $config,
    ) {
    }

    public function index(Request $request): Response
    {
        $services = $this->loadServices();
        $faqItems = $this->content->items('tarifs.questions.liste');
        $filters = $this->content->section('tarifs', 'filtres');
        $next = $this->content->section('tarifs', 'suite');

        $html = $this->views->create($request)->render('site/pages/pricing/index', [
            'currentPath' => self::PATH,
            'title' => $this->content->text('tarifs.referencement.titre'),
            'description' => $this->content->text('tarifs.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/service.css', 'styles/pages/pricing.css'],
            'structuredData' => $this->buildStructuredData($services, $faqItems),
            'services' => $services,
            'faqItems' => $faqItems,
            'emptyLink' => $this->readLink($filters['vide_lien'] ?? null, '#devis'),
            'simulatorLink' => $this->readLink($next['carte_lien'] ?? null, '/simulateur'),
            'nextLinks' => [
                $this->readLink($next['lien_1'] ?? null, '/simulateur-mobile'),
                $this->readLink($next['lien_2'] ?? null, '/realisations'),
                $this->readLink($next['lien_3'] ?? null, '/audit-gratuit'),
            ],
        ]);

        return Response::html($html);
    }

    /**
     * Associe à chaque service du catalogue son nom, sa phrase et son lien modifiables.
     *
     * @return list<array{code: string, name: string, phrase: string, link: array{label: string, url: string}, plans: list<\App\Catalog\Dto\PlanView>}>
     */
    private function loadServices(): array
    {
        $texts = $this->content->section('tarifs', 'services');
        $services = [];
        foreach ($this->plans->groupedByService() as $code => $plans) {
            $services[] = [
                'code' => $code,
                'name' => trim((string) ($texts[$code . '_nom'] ?? '')),
                'phrase' => trim((string) ($texts[$code . '_phrase'] ?? '')),
                'link' => $this->readLink($texts[$code . '_lien'] ?? null, '/services'),
                'plans' => $plans,
            ];
        }

        return $services;
    }

    /**
     * @param list<array{code: string, name: string, phrase: string, link: array{label: string, url: string}, plans: list<\App\Catalog\Dto\PlanView>}> $services
     * @param list<array<string, mixed>> $faqItems
     * @return array<string, mixed>
     */
    private function buildStructuredData(array $services, array $faqItems): array
    {
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . self::PATH;
        $graph = [
            [
                '@type' => 'BreadcrumbList',
                '@id' => $pageUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('tarifs.ouverture.fil_accueil'), 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('tarifs.ouverture.fil_courant'), 'item' => $pageUrl],
                ],
            ],
            [
                '@type' => 'OfferCatalog',
                '@id' => $pageUrl . '#catalog',
                'name' => $this->content->text('tarifs.ouverture.fil_courant'),
                'url' => $pageUrl,
                'itemListElement' => array_map(fn (array $service): array => $this->serviceCatalogSchema($pageUrl, $service), $services),
            ],
        ];
        if (($entities = $this->faqEntities($faqItems)) !== []) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $pageUrl . '#faq', 'mainEntity' => $entities];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @param array{code: string, name: string, phrase: string, link: array{label: string, url: string}, plans: list<\App\Catalog\Dto\PlanView>} $service
     * @return array<string, mixed>
     */
    private function serviceCatalogSchema(string $pageUrl, array $service): array
    {
        $offers = [];
        foreach ($service['plans'] as $plan) {
            $price = [
                '@type' => 'UnitPriceSpecification',
                'price' => $plan->price,
                'priceCurrency' => 'EUR',
                'valueAddedTaxIncluded' => false,
            ];
            if ($plan->isMonthly) {
                $price['unitCode'] = 'MON';
            }
            $offers[] = [
                '@type' => 'Offer',
                'name' => $plan->name,
                'description' => $plan->tagline,
                'price' => $plan->price,
                'priceCurrency' => 'EUR',
                'priceSpecification' => $price,
            ];
        }

        return [
            '@type' => 'OfferCatalog',
            'name' => $service['name'],
            'description' => $service['phrase'],
            'url' => $pageUrl . '#' . $service['code'],
            'itemListElement' => $offers,
        ];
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
                $entities[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
            }
        }

        return $entities;
    }

    /** @return array{label: string, url: string} */
    private function readLink(mixed $raw, string $fallbackUrl): array
    {
        $link = is_array($raw) ? $raw : [];

        return [
            'label' => trim((string) ($link['label'] ?? '')),
            'url' => SafeUrl::sanitize(is_string($link['url'] ?? null) ? $link['url'] : null, allowAnchor: true) ?? $fallbackUrl,
        ];
    }
}
