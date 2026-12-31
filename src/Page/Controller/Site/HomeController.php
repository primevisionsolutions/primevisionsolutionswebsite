<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\ClientLogo\Contract\ClientLogoReaderInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Media\Contract\MediaStorageInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Affiche la page d'accueil publique avec ses logos clients actifs et ses données structurées.
 */
final class HomeController
{
    private const int MIN_MARQUEE_ITEMS = 8;

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly ClientLogoReaderInterface $clientLogos,
        private readonly MediaStorageInterface $media,
        private readonly ViewFactory $views,
        private readonly Config $config,
    ) {
    }

    public function index(Request $request): Response
    {
        $faqItems = $this->content->items('accueil.questions.liste');
        $logos = $this->loadMarqueeLogos();

        $html = $this->views->create($request)->render('site/pages/home/index', [
            'currentPath' => '/',
            'title' => $this->content->text('accueil.referencement.titre'),
            'description' => $this->content->text('accueil.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/home.css'],
            'structuredData' => $this->buildStructuredData($faqItems),
            'clientLogos' => $logos,
            'faqItems' => $faqItems,
            'homeLinks' => $this->loadHomeLinks(),
        ]);

        return Response::html($html);
    }

    /**
     * @return list<array{name: string, src: string, srcset: string, width: int, height: int, url: ?string, repeated: bool}>
     */
    private function loadMarqueeLogos(): array
    {
        if (!$this->settings->get(SettingKey::LinksClientLogos)) {
            return [];
        }

        $baseLogos = [];
        foreach ($this->clientLogos->listVisible() as $logo) {
            if ($logo->logoMediaId === null) {
                continue;
            }
            $media = $this->media->find($logo->logoMediaId);
            if ($media === null) {
                continue;
            }
            $cleanPath = ltrim($media->path, '/');
            $url = is_string($logo->websiteUrl) && SafeUrl::isHttps($logo->websiteUrl)
                ? trim($logo->websiteUrl)
                : null;

            $baseLogos[] = [
                'name' => $logo->name,
                'src' => '/media/' . $cleanPath,
                'srcset' => $this->media->srcset($media->path, $media->width),
                'width' => $media->width,
                'height' => $media->height,
                'url' => $url,
                'repeated' => false,
            ];
        }

        if ($baseLogos === []) {
            return [];
        }

        $result = $baseLogos;
        $count = count($baseLogos);
        $index = 0;
        while (count($result) < self::MIN_MARQUEE_ITEMS) {
            $clone = $baseLogos[$index % $count];
            $clone['repeated'] = true;
            $result[] = $clone;
            $index++;
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $faqItems
     * @return array<string, mixed>
     */
    private function buildStructuredData(array $faqItems): array
    {
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $organization = [
            '@type' => 'Organization',
            '@id' => $baseUrl . '/#organization',
            'name' => 'Prime Vision Solutions',
            'url' => $baseUrl . '/',
            'telephone' => (string) $this->settings->get(SettingKey::ContactPhone),
            'email' => (string) $this->settings->get(SettingKey::ContactEmail),
        ];

        $sameAs = $this->socialLinks();
        if ($sameAs !== []) {
            $organization['sameAs'] = $sameAs;
        }

        if ($this->settings->get(SettingKey::SeoLocalAddress)) {
            $street = trim((string) $this->settings->get(SettingKey::ContactStreet));
            $city = trim((string) $this->settings->get(SettingKey::ContactCity));
            if ($street !== '' || $city !== '') {
                $organization['address'] = [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $street,
                    'addressLocality' => $city,
                    'addressCountry' => 'FR',
                ];
            }
        }

        $graph = [$organization];
        $entities = $this->faqEntities($faqItems);
        if ($entities !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $baseUrl . '/#faq',
                'mainEntity' => $entities,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * @return array<string, array{label: string, url: string}>
     */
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
     * @return array{label: string, url: string}
     */
    private function extractLink(mixed $raw, string $fallbackUrl): array
    {
        if (!is_array($raw)) {
            return ['label' => '', 'url' => $fallbackUrl];
        }
        $label = trim((string) ($raw['label'] ?? ''));
        $url = SafeUrl::sanitize(is_string($raw['url'] ?? null) ? $raw['url'] : null) ?? $fallbackUrl;

        return ['label' => $label, 'url' => $url];
    }

    /**
     * @return list<string>
     */
    private function socialLinks(): array
    {
        $links = [];
        foreach ([SettingKey::SocialFacebook, SettingKey::SocialInstagram, SettingKey::SocialLinkedin] as $key) {
            $url = trim((string) $this->settings->get($key));
            if ($url !== '' && SafeUrl::isHttps($url)) {
                $links[] = $url;
            }
        }

        return $links;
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
            if ($question === '' || $answer === '') {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $answer,
                ],
            ];
        }

        return $entities;
    }
}
