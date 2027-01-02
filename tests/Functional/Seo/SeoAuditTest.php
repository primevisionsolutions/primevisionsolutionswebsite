<?php

declare(strict_types=1);

namespace App\Tests\Functional\Seo;

use App\Tests\Functional\FunctionalTestCase;
use DOMDocument;
use DOMXPath;

/**
 * Parcourt toutes les adresses du plan du site en français et en anglais pour contrôler le SEO.
 */
final class SeoAuditTest extends FunctionalTestCase
{
    /** @var array<string, true> */
    private const array TABLE_PATHS = [
        '/' => true,
        '/services' => true,
        '/creation-site-web' => true,
        '/creation-boutique-en-ligne' => true,
        '/application-sur-mesure' => true,
        '/developpement-application-mobile-ios-android' => true,
        '/design-ui-ux' => true,
        '/chatbot-ia-et-automatisation' => true,
        '/analyse-ingenierie-donnees-data-science' => true,
        '/maintenance-site-web' => true,
        '/tarifs' => true,
        '/realisations' => true,
        '/blog' => true,
        '/about' => true,
        '/contact' => true,
        '/carrieres' => true,
        '/audit-gratuit' => true,
        '/simulateur' => true,
        '/simulateur-mobile' => true,
        '/configurateur-style' => true,
        '/demo-ia' => true,
    ];

    /** @var array<string, list<string>> */
    private const array LOT2_FR = [
        '/' => ['agence web à paris', 'tpe et pme'],
        '/creation-site-web' => ['création de site internet', 'site vitrine', 'paris'],
        '/creation-boutique-en-ligne' => ['site e-commerce', 'boutique en ligne'],
        '/application-sur-mesure' => ['application web', 'logiciel métier', 'sur mesure'],
        '/developpement-application-mobile-ios-android' => ['application mobile', 'ios', 'android'],
        '/design-ui-ux' => ['design ux/ui', 'maquettes'],
        '/chatbot-ia-et-automatisation' => ['chatbot ia', 'automatisation'],
        '/analyse-ingenierie-donnees-data-science' => ['tableau de bord', 'business intelligence'],
        '/maintenance-site-web' => ['maintenance de site internet'],
        '/tarifs' => ['prix', 'création de site internet'],
        '/audit-gratuit' => ['audit de site internet', 'audit seo'],
    ];

    /** @var array<string, list<string>> */
    private const array LOT2_EN = [
        '/' => ['web agency in paris', 'small businesses'],
        '/creation-site-web' => ['website creation', 'brochure', 'paris'],
        '/creation-boutique-en-ligne' => ['e-commerce website', 'online store'],
        '/application-sur-mesure' => ['web application', 'business software', 'custom'],
        '/developpement-application-mobile-ios-android' => ['mobile app', 'ios', 'android'],
        '/design-ui-ux' => ['ux/ui design', 'mockups'],
        '/chatbot-ia-et-automatisation' => ['ai chatbot', 'automation'],
        '/analyse-ingenierie-donnees-data-science' => ['dashboard', 'business intelligence'],
        '/maintenance-site-web' => ['website maintenance'],
        '/tarifs' => ['price', 'website creation'],
        '/audit-gratuit' => ['website audit', 'seo audit'],
    ];

    protected function setUp(): void
    {
        $this->bootKernel();
    }

    public function testSitemapPagesPassSeoChecksInFrenchAndEnglish(): void
    {
        $paths = $this->sitemapPaths();
        self::assertNotEmpty($paths);

        $this->auditLocale($paths, 'fr', self::LOT2_FR);
        $this->auditLocale($paths, 'en', self::LOT2_EN);
    }

    public function testLegacyImagePathsRedirectWith301(): void
    {
        $pairs = [
            '/assets/img/og-image.png' => '/assets/images/partage/og-defaut.png',
            '/assets/img/logo-full.png' => '/assets/images/logo/logo-couleur.png',
        ];
        foreach ($pairs as $from => $to) {
            $res = $this->get($from);
            self::assertSame(301, $res->statusCode(), "Redirection 301 attendue pour {$from}");
            $headers = array_change_key_case($res->headers(), CASE_LOWER);
            self::assertSame($to, $headers['location'] ?? null);
        }
    }

    /**
     * @param list<string> $paths
     * @param array<string, list<string>> $keywordsByPath
     */
    private function auditLocale(array $paths, string $locale, array $keywordsByPath): void
    {
        $titles = [];
        foreach ($paths as $path) {
            $response = $this->get($path, $locale === 'fr' ? [] : ['lang' => $locale]);
            self::assertSame(200, $response->statusCode(), "{$locale} {$path} doit répondre 200");

            $xpath = $this->loadXpath($response->content());
            $this->assertHeadSeo($xpath, $path, $locale, $titles);
            $this->assertSingleH1($xpath, $path, $locale);
            $this->assertJsonLd($xpath, $path, $locale);

            if (isset($keywordsByPath[$path])) {
                $bodyText = $this->visibleText($xpath);
                foreach ($keywordsByPath[$path] as $expr) {
                    self::assertStringContainsString(
                        mb_strtolower($expr, 'UTF-8'),
                        $bodyText,
                        "Expression manquante « {$expr} » sur {$path} [{$locale}]",
                    );
                }
            }
        }
    }

    /**
     * @param array<string, string> $titles
     */
    private function assertHeadSeo(DOMXPath $xpath, string $path, string $locale, array &$titles): void
    {
        $title = trim($xpath->evaluate('string(//title)'));
        self::assertNotSame('', $title, "Titre vide sur {$path} [{$locale}]");
        self::assertArrayNotHasKey($title, $titles, "Titre dupliqué « {$title} » sur {$path} [{$locale}] (déjà sur " . ($titles[$title] ?? '') . ')');
        $titles[$title] = $path;

        if (isset(self::TABLE_PATHS[$path]) && $path !== '/services') {
            self::assertLessThanOrEqual(60, mb_strlen($title, 'UTF-8'), "Titre > 60 signes sur {$path} [{$locale}] : {$title}");
        }
        if (isset(self::TABLE_PATHS[$path])) {
            $desc = trim($xpath->evaluate('string(//meta[@name="description"]/@content)'));
            $len = mb_strlen($desc, 'UTF-8');
            self::assertGreaterThanOrEqual(120, $len, "Description < 120 signes ({$len}) sur {$path} [{$locale}]");
            self::assertLessThanOrEqual(160, $len, "Description > 160 signes ({$len}) sur {$path} [{$locale}]");
        }

        $canonical = trim($xpath->evaluate('string(//link[@rel="canonical"]/@href)'));
        self::assertNotSame('', $canonical, "Canonique manquante sur {$path} [{$locale}]");

        $ogImage = trim($xpath->evaluate('string(//meta[@property="og:image"]/@content)'));
        self::assertNotSame('', $ogImage, "og:image manquante sur {$path} [{$locale}]");
        $this->assertImageAccessible($ogImage, $path, $locale);
    }

    private function assertImageAccessible(string $ogImage, string $path, string $locale): void
    {
        $parsedPath = (string) parse_url($ogImage, PHP_URL_PATH);
        $cleanPath = (string) preg_replace('#^/assets/v[a-zA-Z0-9._-]+/#', '/assets/', $parsedPath);
        $absFile = dirname(__DIR__, 3) . '/public/' . ltrim($cleanPath, '/');
        self::assertFileExists($absFile, "og:image introuvable ({$ogImage}) sur {$path} [{$locale}]");
    }

    private function assertSingleH1(DOMXPath $xpath, string $path, string $locale): void
    {
        $h1Nodes = $xpath->query('//h1');
        self::assertNotFalse($h1Nodes);
        self::assertSame(1, $h1Nodes->length, "Un seul h1 attendu sur {$path} [{$locale}]");
    }

    private function assertJsonLd(DOMXPath $xpath, string $path, string $locale): void
    {
        $scripts = $xpath->query('//script[@type="application/ld+json"]');
        self::assertNotFalse($scripts);
        self::assertGreaterThanOrEqual(1, $scripts->length, "JSON-LD manquant sur {$path} [{$locale}]");

        $raw = trim((string) $scripts->item(0)?->textContent);
        $decoded = json_decode($raw, true);
        self::assertIsArray($decoded, "JSON-LD invalide sur {$path} [{$locale}]");
        $graph = $decoded['@graph'] ?? [];
        self::assertIsArray($graph, "@graph manquant sur {$path} [{$locale}]");

        $hasOrg = false;
        $hasWebSite = false;
        foreach ($graph as $node) {
            if (!is_array($node)) {
                continue;
            }
            $type = $node['@type'] ?? null;
            if (is_array($type) && in_array('Organization', $type, true) && in_array('ProfessionalService', $type, true)) {
                $hasOrg = true;
                self::assertSame('PRIME VISION SOLUTIONS', $node['legalName'] ?? null);
                self::assertArrayHasKey('logo', $node);
                self::assertArrayHasKey('image', $node);
            }
            if ($type === 'WebSite') {
                $hasWebSite = true;
            }
            if ($type === 'Service') {
                $providerId = is_array($node['provider'] ?? null) ? (string) ($node['provider']['@id'] ?? '') : '';
                self::assertStringEndsWith('#organization', $providerId, "Service.provider.@id attendu sur {$path} [{$locale}]");
            }
        }
        self::assertTrue($hasOrg, "Organization + ProfessionalService manquant sur {$path} [{$locale}]");
        if ($path === '/') {
            self::assertTrue($hasWebSite, "WebSite manquant sur / [{$locale}]");
        }
    }

    /**
     * @return list<string>
     */
    private function sitemapPaths(): array
    {
        $xml = $this->get('/sitemap.xml')->content();
        $doc = new DOMDocument();
        $doc->loadXML($xml);
        $paths = [];
        foreach ($doc->getElementsByTagName('loc') as $loc) {
            $path = (string) parse_url(trim($loc->textContent), PHP_URL_PATH);
            $paths[$path !== '' ? $path : '/'] = true;
        }

        return array_keys($paths);
    }

    private function loadXpath(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($doc);
    }

    private function visibleText(DOMXPath $xpath): string
    {
        $body = $xpath->query('//main');
        $text = $body !== false && $body->length > 0 ? (string) $body->item(0)?->textContent : '';
        $normalized = (string) preg_replace('/\s+/u', ' ', $text);

        return mb_strtolower($normalized, 'UTF-8');
    }
}
