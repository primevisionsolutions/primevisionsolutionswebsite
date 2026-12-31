<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;

/**
 * Affiche la page publique des huit services avec aide au choix et données structurées.
 */
final class ServicesController
{
    private const array ANCHOR_DEFAULTS = [
        1 => ['label' => 'Site web', 'url' => '#web'], 2 => ['label' => 'Boutique en ligne', 'url' => '#shop'],
        3 => ['label' => 'Design UI et UX', 'url' => '#ux'], 4 => ['label' => 'Application sur mesure', 'url' => '#app'],
        5 => ['label' => 'Application mobile', 'url' => '#mobile'], 6 => ['label' => 'Chatbot IA et automatisation', 'url' => '#ai'],
        7 => ['label' => 'Analyse de données', 'url' => '#data'], 8 => ['label' => 'Maintenance', 'url' => '#maint'],
    ];

    private const array NEED_DEFAULTS = [
        1 => ['service' => ['label' => 'Découvrir', 'url' => '/creation-site-web'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=web'], 'a1' => ['label' => 'Maintenance', 'url' => '/maintenance-site-web'], 'a2' => ['label' => 'Design UI et UX', 'url' => '/design-ui-ux']],
        2 => ['service' => ['label' => 'Découvrir', 'url' => '/creation-boutique-en-ligne'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=shop'], 'a1' => ['label' => 'Site web', 'url' => '/creation-site-web'], 'a2' => ['label' => 'Analyse de données', 'url' => '/analyse-ingenierie-donnees-data-science']],
        3 => ['service' => ['label' => 'Découvrir', 'url' => '/design-ui-ux'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=ux'], 'a1' => ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure'], 'a2' => ['label' => 'Application mobile', 'url' => '/developpement-application-mobile-ios-android']],
        4 => ['service' => ['label' => 'Découvrir', 'url' => '/application-sur-mesure'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=app'], 'a1' => ['label' => 'Analyse de données', 'url' => '/analyse-ingenierie-donnees-data-science'], 'a2' => ['label' => 'Chatbot IA et automatisation', 'url' => '/chatbot-ia-et-automatisation']],
        5 => ['service' => ['label' => 'Découvrir', 'url' => '/developpement-application-mobile-ios-android'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=mobile'], 'a1' => ['label' => 'Design UI et UX', 'url' => '/design-ui-ux'], 'a2' => ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure']],
        6 => ['service' => ['label' => 'Découvrir', 'url' => '/chatbot-ia-et-automatisation'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=ai'], 'a1' => ['label' => 'Site web', 'url' => '/creation-site-web'], 'a2' => ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure']],
        7 => ['service' => ['label' => 'Découvrir', 'url' => '/analyse-ingenierie-donnees-data-science'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=data'], 'a1' => ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure'], 'a2' => ['label' => 'Boutique en ligne', 'url' => '/creation-boutique-en-ligne']],
        8 => ['service' => ['label' => 'Découvrir', 'url' => '/maintenance-site-web'], 'devis' => ['label' => 'Demander un devis', 'url' => '/contact?service=maint'], 'a1' => ['label' => 'Site web', 'url' => '/creation-site-web'], 'a2' => ['label' => 'Boutique en ligne', 'url' => '/creation-boutique-en-ligne']],
    ];

    private const array CARD_DEFAULTS = [
        'web' => ['section' => 'groupe_visible', 'label' => 'Site web', 'url' => '/creation-site-web', 'extra' => null],
        'shop' => ['section' => 'groupe_visible', 'label' => 'Boutique en ligne', 'url' => '/creation-boutique-en-ligne', 'extra' => null],
        'ux' => ['section' => 'groupe_visible', 'label' => 'Design UI et UX', 'url' => '/design-ui-ux', 'extra' => ['label' => 'Trouver mon style', 'url' => '/configurateur-style']],
        'app' => ['section' => 'groupe_efficacite', 'label' => 'Application sur mesure', 'url' => '/application-sur-mesure', 'extra' => null],
        'mobile' => ['section' => 'groupe_efficacite', 'label' => 'Application mobile', 'url' => '/developpement-application-mobile-ios-android', 'extra' => ['label' => 'Simuler mon application', 'url' => '/simulateur-mobile']],
        'ai' => ['section' => 'groupe_efficacite', 'label' => 'Chatbot IA et automatisation', 'url' => '/chatbot-ia-et-automatisation', 'extra' => ['label' => 'Voir la démonstration', 'url' => '/demo-ia']],
        'data' => ['section' => 'groupe_duree', 'label' => 'Analyse de données', 'url' => '/analyse-ingenierie-donnees-data-science', 'extra' => null],
        'maint' => ['section' => 'groupe_duree', 'label' => 'Maintenance', 'url' => '/maintenance-site-web', 'extra' => null],
    ];

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly Config $config,
    ) {
    }

    public function index(Request $request): Response
    {
        $faqItems = $this->content->items('services.questions.liste');
        $serviceCards = $this->loadServiceCards();
        $ouverture = $this->content->section('services', 'ouverture');
        $progression = $this->content->section('services', 'progression');

        $html = $this->views->create($request)->render('site/pages/services/index', [
            'currentPath' => '/services',
            'title' => $this->content->text('services.referencement.titre'),
            'description' => $this->content->text('services.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/services.css'],
            'structuredData' => $this->buildStructuredData($serviceCards, $faqItems),
            'faqItems' => $faqItems,
            'heroLinks' => [
                'devis' => $this->extractLink($ouverture['cta_devis'] ?? null, '/contact', 'Demander un devis'),
                'tarifs' => $this->extractLink($ouverture['cta_tarifs'] ?? null, '/tarifs', 'Consulter les tarifs'),
            ],
            'anchorLinks' => $this->loadAnchorLinks($ouverture),
            'needItems' => $this->loadNeedItems(),
            'serviceCards' => $serviceCards,
            'progressLinks' => [
                'simulateur' => $this->extractLink($progression['cta_simulateur'] ?? null, '/simulateur', 'Simuler mon budget'),
                'realisations' => $this->extractLink($progression['cta_realisations'] ?? null, '/realisations', 'Voir nos réalisations'),
            ],
        ]);

        return Response::html($html);
    }

    /**
     * @param array<string, mixed> $ouverture
     * @return list<array{label: string, url: string}>
     */
    private function loadAnchorLinks(array $ouverture): array
    {
        $links = [];
        foreach (self::ANCHOR_DEFAULTS as $i => $default) {
            $links[] = $this->extractLink($ouverture['ancre_' . $i . '_lien'] ?? null, $default['url'], $default['label']);
        }

        return $links;
    }

    /** @return list<array{phrase: string, title: string, text: string, service: array{label: string, url: string}, devis: array{label: string, url: string}, related: list<array{label: string, url: string}>}> */
    private function loadNeedItems(): array
    {
        $besoins = $this->content->section('services', 'besoins');
        $items = [];
        foreach (self::NEED_DEFAULTS as $i => $defaults) {
            $prefix = 'besoin_' . $i . '_';
            $items[] = [
                'phrase' => trim((string) ($besoins[$prefix . 'phrase'] ?? '')),
                'title' => trim((string) ($besoins[$prefix . 'titre'] ?? '')),
                'text' => trim((string) ($besoins[$prefix . 'texte'] ?? '')),
                'service' => $this->extractLink($besoins[$prefix . 'lien_service'] ?? null, $defaults['service']['url'], $defaults['service']['label']),
                'devis' => $this->extractLink($besoins[$prefix . 'lien_devis'] ?? null, $defaults['devis']['url'], $defaults['devis']['label']),
                'related' => [
                    $this->extractLink($besoins[$prefix . 'associe_1'] ?? null, $defaults['a1']['url'], $defaults['a1']['label']),
                    $this->extractLink($besoins[$prefix . 'associe_2'] ?? null, $defaults['a2']['url'], $defaults['a2']['label']),
                ],
            ];
        }

        return $items;
    }

    /** @return array<string, array{link: array{label: string, url: string}, devis: array{label: string, url: string}, tarifs: array{label: string, url: string}, extra: ?array{label: string, url: string}}> */
    private function loadServiceCards(): array
    {
        $sections = [
            'groupe_visible' => $this->content->section('services', 'groupe_visible'),
            'groupe_efficacite' => $this->content->section('services', 'groupe_efficacite'),
            'groupe_duree' => $this->content->section('services', 'groupe_duree'),
        ];
        $cards = [];
        foreach (self::CARD_DEFAULTS as $code => $meta) {
            $s = $sections[$meta['section']];
            $cards[$code] = [
                'link' => $this->extractLink($s[$code . '_lien'] ?? null, $meta['url'], $meta['label']),
                'devis' => $this->extractLink($s[$code . '_devis'] ?? null, '/contact?service=' . $code, 'Devis'),
                'tarifs' => $this->extractLink($s[$code . '_tarifs'] ?? null, '/tarifs#' . $code, 'Tarifs'),
                'extra' => $meta['extra'] !== null
                    ? $this->extractLink($s[$code . '_outil'] ?? null, $meta['extra']['url'], $meta['extra']['label'])
                    : null,
            ];
        }

        return $cards;
    }

    /**
     * @param array<string, array{link: array{label: string, url: string}}> $serviceCards
     * @param list<array<string, mixed>> $faqItems
     * @return array<string, mixed>
     */
    private function buildStructuredData(array $serviceCards, array $faqItems): array
    {
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $graph = [
            [
                '@type' => 'BreadcrumbList',
                '@id' => $baseUrl . '/services#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('services.ouverture.fil_accueil'), 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('services.ouverture.fil_courant'), 'item' => $baseUrl . '/services'],
                ],
            ],
            $this->serviceListSchema($baseUrl, $serviceCards),
        ];
        if (($entities = $this->faqEntities($faqItems)) !== []) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $baseUrl . '/services#faq', 'mainEntity' => $entities];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @param array<string, array{link: array{label: string, url: string}}> $serviceCards
     * @return array<string, mixed>
     */
    private function serviceListSchema(string $baseUrl, array $serviceCards): array
    {
        $elements = [];
        $position = 1;
        foreach ($serviceCards as $card) {
            $url = $card['link']['url'];
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $card['link']['label'],
                'url' => str_starts_with($url, 'http') ? $url : $baseUrl . $url,
            ];
        }

        return ['@type' => 'ItemList', '@id' => $baseUrl . '/services#list', 'itemListElement' => $elements];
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
