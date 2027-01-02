<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Catalog\Contract\PlanDirectoryInterface;
use App\Catalog\Dto\PlanView;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Contract\PageSchemasInterface;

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
        private readonly PageSchemasInterface $pageSchemas,
        private readonly ContentSchemasInterface $contentSchemas,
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
     * @return list<array{code: string, name: string, phrase: string, link: array{label: string, url: string}, plans: list<PlanView>}>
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
        $catalog = array_map(static fn (array $service): array => [
            'code' => $service['code'],
            'name' => $service['name'],
            'phrase' => $service['phrase'],
            'offers' => array_map(static fn (PlanView $plan): array => [
                'name' => $plan->name,
                'tagline' => $plan->tagline,
                'price' => $plan->price,
                'isMonthly' => $plan->isMonthly,
            ], $service['plans']),
        ], $services);
        $pageName = $this->content->text('tarifs.ouverture.fil_courant');

        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs(self::PATH, [
                ['name' => $this->content->text('tarifs.ouverture.fil_accueil'), 'path' => '/'],
                ['name' => $pageName, 'path' => self::PATH],
            ]),
            $this->contentSchemas->offerCatalog(self::PATH, $pageName, $catalog),
            $this->pageSchemas->faq(self::PATH, $faqItems),
        );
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
