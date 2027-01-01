<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche la page de présentation de l'agence et ses données structurées.
 */
final class AboutController
{
    private const string PATH = '/about';

    /** Ordre des cartes de la maquette et adresse de repli de chaque service. */
    private const array SERVICE_URLS = [
        'web' => '/creation-site-web',
        'shop' => '/creation-boutique-en-ligne',
        'mobile' => '/developpement-application-mobile-ios-android',
        'ux' => '/design-ui-ux',
        'app' => '/application-sur-mesure',
        'maint' => '/maintenance-site-web',
        'ai' => '/chatbot-ia-et-automatisation',
        'data' => '/analyse-ingenierie-donnees-data-science',
    ];

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
    ) {
    }

    public function index(Request $request): Response
    {
        $hero = $this->content->section('agence', 'ouverture');
        $address = $this->content->section('agence', 'adresse');

        $html = $this->views->create($request)->render('site/pages/about/index', [
            'currentPath' => self::PATH,
            'title' => $this->content->text('agence.referencement.titre'),
            'description' => $this->content->text('agence.referencement.description'),
            'pageStyles' => ['styles/pages/about.css'],
            'structuredData' => $this->buildStructuredData(),
            'heroLinks' => [
                'contact' => $this->readLink($hero['cta_contact'] ?? null, '/contact'),
                'projects' => $this->readLink($hero['cta_realisations'] ?? null, '/realisations'),
            ],
            'serviceLinks' => $this->loadServiceLinks(),
            'words' => $this->loadWords(),
            'contactLink' => $this->readLink($address['cta_contact'] ?? null, '/contact'),
        ]);

        return Response::html($html);
    }

    /** @return array<string, array{label: string, url: string}> */
    private function loadServiceLinks(): array
    {
        $texts = $this->content->section('agence', 'metiers');
        $links = [];
        foreach (self::SERVICE_URLS as $code => $fallbackUrl) {
            $links[$code] = $this->readLink($texts[$code . '_lien'] ?? null, $fallbackUrl);
        }

        return $links;
    }

    /**
     * Écarte les lignes incomplètes : un mot sans traduction n'aurait rien à montrer.
     *
     * @return list<array{word: string, meaning: string}>
     */
    private function loadWords(): array
    {
        $words = [];
        foreach ($this->content->items('agence.mots.liste') as $item) {
            $word = trim((string) ($item['mot'] ?? ''));
            $meaning = trim((string) ($item['traduction'] ?? ''));
            if ($word !== '' && $meaning !== '') {
                $words[] = ['word' => $word, 'meaning' => $meaning];
            }
        }

        return $words;
    }

    /** @return array<string, mixed> */
    private function buildStructuredData(): array
    {
        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs(self::PATH, [
                ['name' => $this->content->text('agence.ouverture.fil_accueil'), 'path' => '/'],
                ['name' => $this->content->text('agence.ouverture.fil_courant'), 'path' => self::PATH],
            ]),
            $this->pageSchemas->organization(),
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
