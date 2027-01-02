<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\ClientLogo\Contract\ClientLogoReaderInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Media\Contract\MediaStorageInterface;
use App\Seo\Contract\PageSchemasInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Affiche la page d'accueil publique avec ses logos clients actifs et ses données structurées.
 */
final class HomeController
{
    private const int MIN_MARQUEE_ITEMS = 8;

    private const array BLADE_DEFAULTS = [
        1 => ['label' => 'Sites web', 'url' => '/creation-site-web'], 2 => ['label' => 'Boutiques en ligne', 'url' => '/creation-boutique-en-ligne'],
        3 => ['label' => 'Applications', 'url' => '/application-sur-mesure'], 4 => ['label' => 'Assistant IA', 'url' => '/chatbot-ia-et-automatisation'],
        5 => ['label' => 'Design UI et UX', 'url' => '/design-ui-ux'],
    ];

    private const array SERVICE_DEFAULTS = [
        1 => ['label' => 'Site web', 'url' => '/creation-site-web'], 2 => ['label' => 'Boutique en ligne', 'url' => '/creation-boutique-en-ligne'],
        3 => ['label' => 'Application sur mesure', 'url' => '/application-sur-mesure'], 4 => ['label' => 'Application mobile', 'url' => '/developpement-application-mobile-ios-android'],
        5 => ['label' => 'Chatbot et automatisation', 'url' => '/chatbot-ia-et-automatisation'], 6 => ['label' => 'Analyse de données', 'url' => '/analyse-ingenierie-donnees-data-science'],
        7 => ['label' => 'Design UI et UX', 'url' => '/design-ui-ux'], 8 => ['label' => 'Maintenance', 'url' => '/maintenance-site-web'],
    ];

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly ClientLogoReaderInterface $clientLogos,
        private readonly MediaStorageInterface $media,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
    ) {
    }

    public function index(Request $request): Response
    {
        $faqItems = $this->content->items('accueil.questions.liste');
        $lead = $this->content->text('accueil.ouverture.sous_titre');
        $heroLead = (string) preg_replace('/(savoir)-(faire)/iu', "$1\u{2060}-\u{2060}$2", $lead);

        $html = $this->views->create($request)->render('site/pages/home/index', [
            'currentPath' => '/',
            'title' => $this->content->text('accueil.referencement.titre'),
            'description' => $this->content->text('accueil.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/home.css'],
            'structuredData' => $this->buildStructuredData($faqItems),
            'clientLogos' => $this->loadMarqueeLogos(),
            'faqItems' => $faqItems,
            'heroLead' => $heroLead,
            'homeLinks' => $this->loadHomeLinks(),
            'bladeLinks' => $this->loadIndexedLinks('ouverture', 'lame_', self::BLADE_DEFAULTS),
            'serviceLinks' => $this->loadIndexedLinks('services', 'item_', self::SERVICE_DEFAULTS),
        ]);

        return Response::html($html);
    }

    /** @return list<array{name: string, src: string, srcset: string, width: int, height: int, url: ?string, repeated: bool}> */
    private function loadMarqueeLogos(): array
    {
        if (!$this->settings->get(SettingKey::LinksClientLogos)) {
            return [];
        }
        $base = [];
        foreach ($this->clientLogos->listVisible() as $logo) {
            $media = $logo->logoMediaId !== null ? $this->media->find($logo->logoMediaId) : null;
            if ($media === null) {
                continue;
            }
            $srcset = $this->media->srcset($media->path, $media->width);
            $base[] = [
                'name' => $logo->name, 'src' => '/media/' . ltrim($media->path, '/'),
                'srcset' => str_contains($srcset, ',') ? $srcset : '',
                'width' => $media->width, 'height' => $media->height,
                'url' => $this->sanitizeHttpUrl($logo->websiteUrl), 'repeated' => false,
            ];
        }
        if ($base === []) {
            return [];
        }
        $result = $base;
        for ($i = 0; count($result) < self::MIN_MARQUEE_ITEMS; $i++) {
            $result[] = [...$base[$i % count($base)], 'repeated' => true];
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $faqItems
     * @return array<string, mixed>
     */
    private function buildStructuredData(array $faqItems): array
    {
        return $this->pageSchemas->graph(
            $this->pageSchemas->organization(),
            $this->pageSchemas->webSite(),
            $this->pageSchemas->faq('/', $faqItems),
        );
    }

    /** @return array<string, array{label: string, url: string}> */
    private function loadHomeLinks(): array
    {
        $ouverture = $this->content->section('accueil', 'ouverture');
        $parcours = $this->content->section('accueil', 'parcours');
        $ecrans = $this->content->section('accueil', 'ecrans');
        $esquisse = $this->content->section('accueil', 'esquisse');
        $equipe = $this->content->section('accueil', 'equipe');

        return [
            'cta_devis' => $this->extractLink($ouverture['cta_devis'] ?? null, '/contact'),
            'cta_realisations' => $this->extractLink($ouverture['cta_realisations'] ?? null, '/realisations'),
            'parcours_1' => $this->extractLink($parcours['etape_1_lien'] ?? null, '/audit-gratuit'),
            'parcours_2' => $this->extractLink($parcours['etape_2_lien'] ?? null, '/design-ui-ux'),
            'parcours_3' => $this->extractLink($parcours['etape_3_lien'] ?? null, '/creation-site-web'),
            'ecrans_bouton' => $this->extractLink($ecrans['bouton'] ?? null, '/realisations'),
            'esquisse_bouton' => $this->extractLink($esquisse['bouton'] ?? null, '/contact'),
            'equipe_bouton' => $this->extractLink($equipe['bouton'] ?? null, '/about'),
        ];
    }

    /**
     * @param array<int, array{label: string, url: string}> $defaults
     * @return array<int, array{label: string, url: string}>
     */
    private function loadIndexedLinks(string $section, string $prefix, array $defaults): array
    {
        $fields = $this->content->section('accueil', $section);
        $links = [];
        foreach ($defaults as $index => $default) {
            $links[$index] = $this->extractLink($fields[$prefix . $index . '_lien'] ?? null, $default['url'], $default['label']);
        }

        return $links;
    }

    private function sanitizeHttpUrl(?string $raw): ?string
    {
        if (!is_string($raw)) {
            return null;
        }
        $url = trim($raw);
        if ($url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url) === 1 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || ($parts['host'] ?? '') === '') {
            return null;
        }

        return in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) ? $url : null;
    }

    /** @return array{label: string, url: string} */
    private function extractLink(mixed $raw, string $fallbackUrl, string $fallbackLabel = ''): array
    {
        if (!is_array($raw)) {
            return ['label' => $fallbackLabel, 'url' => $fallbackUrl];
        }
        $label = trim((string) ($raw['label'] ?? ''));

        return [
            'label' => $label !== '' ? $label : $fallbackLabel,
            'url' => SafeUrl::sanitize(is_string($raw['url'] ?? null) ? $raw['url'] : null) ?? $fallbackUrl,
        ];
    }
}
