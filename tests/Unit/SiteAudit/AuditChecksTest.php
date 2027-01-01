<?php

declare(strict_types=1);

namespace App\Tests\Unit\SiteAudit;

use App\Core\Container;
use App\Core\Kernel;
use App\SiteAudit\Check\AfterHoursCheck;
use App\SiteAudit\Check\AiReadabilityCheck;
use App\SiteAudit\Check\AssetsCheck;
use App\SiteAudit\Check\BrowserCacheCheck;
use App\SiteAudit\Check\CanonicalLangCheck;
use App\SiteAudit\Check\CompressionCheck;
use App\SiteAudit\Check\ContactCtaCheck;
use App\SiteAudit\Check\DescriptionCheck;
use App\SiteAudit\Check\DirectContactCheck;
use App\SiteAudit\Check\FaviconCheck;
use App\SiteAudit\Check\HeadingsCheck;
use App\SiteAudit\Check\HttpsCheck;
use App\SiteAudit\Check\ImageAltCheck;
use App\SiteAudit\Check\LandmarksCheck;
use App\SiteAudit\Check\LayoutStabilityCheck;
use App\SiteAudit\Check\LegalPagesCheck;
use App\SiteAudit\Check\PageWeightCheck;
use App\SiteAudit\Check\ResponseTimeCheck;
use App\SiteAudit\Check\SecurityHeadersCheck;
use App\SiteAudit\Check\ServerVersionCheck;
use App\SiteAudit\Check\SitemapCheck;
use App\SiteAudit\Check\StructuredDataCheck;
use App\SiteAudit\Check\TitleCheck;
use App\SiteAudit\Check\ViewportCheck;
use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\PageSnapshot;
use App\SiteAudit\Service\PageDocumentFactory;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Vérifie que les 24 critères totalisent exactement 100 points et couvrent réussi, moyen et raté.
 */
final class AuditChecksTest extends TestCase
{
    private PageDocumentFactory $parser;

    protected function setUp(): void
    {
        $this->parser = new PageDocumentFactory();
    }

    public function testRegisteredChecksTotal100PointsWithExpectedPillars(): void
    {
        $kernel = new Kernel(dirname(__DIR__, 3));
        $prop = new ReflectionProperty($kernel, 'container');
        /** @var Container $container */
        $container = $prop->getValue($kernel);

        /** @var list<AuditCheckInterface> $checks */
        $checks = $container->tagged(AuditCheckInterface::class);
        self::assertCount(24, $checks);

        $byPillar = [
            AuditPillar::Speed->value => 0,
            AuditPillar::Google->value => 0,
            AuditPillar::Security->value => 0,
            AuditPillar::Phone->value => 0,
            AuditPillar::Contact->value => 0,
        ];
        $codes = [];

        foreach ($checks as $check) {
            $codes[] = $check->code();
            $byPillar[$check->pillar()->value] += $check->maxPoints();
        }

        self::assertCount(24, array_unique($codes), 'Codes de critères dupliqués.');
        self::assertSame([
            'speed' => 20,
            'google' => 25,
            'security' => 20,
            'phone' => 20,
            'contact' => 15,
        ], $byPillar);
        self::assertSame(100, array_sum($byPillar));
    }

    public function testSpeedChecks(): void
    {
        $rt = new ResponseTimeCheck();
        self::assertSame(6, $rt->evaluate($this->snap(responseTime: 0.4))->points);
        self::assertSame(3, $rt->evaluate($this->snap(responseTime: 1.0))->points);
        self::assertSame(1, $rt->evaluate($this->snap(responseTime: 3.5))->points);

        $comp = new CompressionCheck();
        self::assertSame(4, $comp->evaluate($this->snap(headers: ['content-encoding' => 'br'], size: 50000))->points);
        self::assertSame(0, $comp->evaluate($this->snap(headers: [], size: 50000))->points);

        $pw = new PageWeightCheck();
        self::assertSame(4, $pw->evaluate($this->snap(size: 50 * 1024))->points);
        self::assertSame(2, $pw->evaluate($this->snap(size: 200 * 1024))->points);
        self::assertSame(0, $pw->evaluate($this->snap(size: 1200 * 1024))->points);

        $bc = new BrowserCacheCheck();
        self::assertSame(3, $bc->evaluate($this->snap(headers: ['cache-control' => 'public, max-age=31536000']))->points);
        self::assertSame(1, $bc->evaluate($this->snap(headers: ['etag' => '"v1"']))->points);
        self::assertSame(0, $bc->evaluate($this->snap(headers: []))->points);

        $as = new AssetsCheck();
        $goodHtml = '<html><head><script defer src="a.js"></script></head><body><picture><source type="image/webp" srcset="a.webp"><img src="a.jpg" alt="x"></picture></body></html>';
        $badHtml = '<html><head>' . str_repeat('<script src="b.js"></script>', 6) . '</head><body>'
            . str_repeat('<img src="a.jpg" alt="x">', 6) . '</body></html>';
        self::assertSame(3, $as->evaluate($this->snap(html: $goodHtml))->points);
        self::assertLessThan(3, $as->evaluate($this->snap(html: $badHtml))->points);
    }

    public function testGoogleChecks(): void
    {
        $title = new TitleCheck();
        self::assertSame(5, $title->evaluate($this->snap(html: '<title>' . str_repeat('a', 45) . '</title>'))->points);
        self::assertGreaterThan(0, $title->evaluate($this->snap(html: '<title>Court</title>'))->points);
        self::assertSame(0, $title->evaluate($this->snap(html: '<html></html>'))->points);

        $desc = new DescriptionCheck();
        self::assertSame(4, $desc->evaluate($this->snap(html: '<meta name="description" content="' . str_repeat('d', 140) . '">'))->points);
        self::assertGreaterThan(0, $desc->evaluate($this->snap(html: '<meta name="description" content="Courte">'))->points);
        self::assertSame(0, $desc->evaluate($this->snap(html: '<html></html>'))->points);

        $head = new HeadingsCheck();
        self::assertSame(5, $head->evaluate($this->snap(html: '<h1>T</h1><h2>1</h2><h2>2</h2>'))->points);
        self::assertSame(3, $head->evaluate($this->snap(html: '<h1>T</h1>'))->points);
        self::assertSame(3, $head->evaluate($this->snap(html: '<h1>1</h1><h1>2</h1>'))->points);
        self::assertSame(0, $head->evaluate($this->snap(html: '<p>Pas de titre</p>'))->points);

        $canon = new CanonicalLangCheck();
        self::assertSame(4, $canon->evaluate($this->snap(html: '<html lang="fr"><head><link rel="canonical" href="https://example.com/"></head></html>'))->points);
        self::assertSame(2, $canon->evaluate($this->snap(html: '<html lang="fr"><head></head></html>'))->points);
        self::assertSame(0, $canon->evaluate($this->snap(html: '<html><head><meta name="robots" content="noindex"></head></html>'))->points);

        $sd = new StructuredDataCheck();
        $fullSd = '<script type="application/ld+json">{"@type":"Organization"}</script><meta property="og:title" content="T"><meta property="og:description" content="D"><meta property="og:image" content="I">';
        self::assertSame(4, $sd->evaluate($this->snap(html: $fullSd))->points);
        self::assertSame(2, $sd->evaluate($this->snap(html: '<script type="application/ld+json">{"@type":"Organization"}</script>'))->points);
        self::assertSame(0, $sd->evaluate($this->snap(html: '<html></html>'))->points);

        $sm = new SitemapCheck();
        self::assertSame(3, $sm->evaluate($this->snap(hasSitemap: true))->points);
        self::assertSame(0, $sm->evaluate($this->snap(hasSitemap: false))->points);
    }

    public function testSecurityChecks(): void
    {
        $https = new HttpsCheck();
        self::assertSame(6, $https->evaluate($this->snap(url: 'https://example.com/', httpRedirectsToHttps: true))->points);
        self::assertSame(4, $https->evaluate($this->snap(url: 'https://example.com/', httpRedirectsToHttps: false))->points);
        self::assertSame(0, $https->evaluate($this->snap(url: 'http://example.com/'))->points);

        $sh = new SecurityHeadersCheck();
        $allHeaders = [
            'strict-transport-security' => 'max-age=31536000',
            'content-security-policy' => "default-src 'self'",
            'x-content-type-options' => 'nosniff',
            'x-frame-options' => 'DENY',
            'referrer-policy' => 'no-referrer',
        ];
        self::assertSame(6, $sh->evaluate($this->snap(headers: $allHeaders))->points);
        self::assertGreaterThan(0, $sh->evaluate($this->snap(headers: ['x-content-type-options' => 'nosniff']))->points);
        self::assertSame(0, $sh->evaluate($this->snap(headers: []))->points);

        $sv = new ServerVersionCheck();
        self::assertSame(3, $sv->evaluate($this->snap(headers: ['server' => 'nginx']))->points);
        self::assertSame(0, $sv->evaluate($this->snap(headers: ['server' => 'nginx/1.24.0']))->points);

        $lp = new LegalPagesCheck();
        self::assertSame(5, $lp->evaluate($this->snap(html: '<a href="/mentions-legales">Mentions</a><a href="/confidentialite">Conf</a>'))->points);
        self::assertSame(3, $lp->evaluate($this->snap(html: '<a href="/mentions-legales">Mentions</a>'))->points);
        self::assertSame(0, $lp->evaluate($this->snap(html: '<a href="/">Accueil</a>'))->points);
    }

    public function testPhoneChecks(): void
    {
        $vp = new ViewportCheck();
        self::assertSame(5, $vp->evaluate($this->snap(html: '<meta name="viewport" content="width=device-width, initial-scale=1">'))->points);
        self::assertSame(0, $vp->evaluate($this->snap(html: '<html></html>'))->points);

        $alt = new ImageAltCheck();
        self::assertSame(5, $alt->evaluate($this->snap(html: '<img src="a.jpg" alt="ok">'))->points);
        self::assertGreaterThan(0, $alt->evaluate($this->snap(html: '<img src="a.jpg" alt="ok"><img src="b.jpg">'))->points);
        self::assertSame(0, $alt->evaluate($this->snap(html: '<img src="a.jpg"><img src="b.jpg">'))->points);

        $ls = new LayoutStabilityCheck();
        self::assertSame(4, $ls->evaluate($this->snap(html: '<img src="a.jpg" width="10" height="10">'))->points);
        self::assertSame(2, $ls->evaluate($this->snap(html: '<img src="a.jpg" width="10" height="10"><img src="b.jpg">'))->points);
        self::assertSame(0, $ls->evaluate($this->snap(html: '<img src="a.jpg"><img src="b.jpg">'))->points);

        $lm = new LandmarksCheck();
        self::assertSame(4, $lm->evaluate($this->snap(html: '<header></header><nav></nav><main></main><footer></footer>'))->points);
        self::assertSame(2, $lm->evaluate($this->snap(html: '<header></header><main></main>'))->points);
        self::assertSame(0, $lm->evaluate($this->snap(html: '<div></div>'))->points);

        $fav = new FaviconCheck();
        self::assertSame(2, $fav->evaluate($this->snap(html: '<link rel="icon" href="/favicon.ico">'))->points);
        self::assertSame(0, $fav->evaluate($this->snap(html: '<html></html>'))->points);
    }

    public function testContactChecks(): void
    {
        $cta = new ContactCtaCheck();
        self::assertSame(5, $cta->evaluate($this->snap(html: '<a href="/contact">Nous contacter</a><a href="/devis">Devis</a><form></form>'))->points);
        self::assertSame(3, $cta->evaluate($this->snap(html: '<form></form>'))->points);
        self::assertSame(0, $cta->evaluate($this->snap(html: '<p>Rien</p>'))->points);

        $dc = new DirectContactCheck();
        self::assertSame(3, $dc->evaluate($this->snap(html: '<a href="mailto:a@example.com">Mail</a>'))->points);
        self::assertSame(0, $dc->evaluate($this->snap(html: '<p>Sans lien</p>'))->points);

        $ah = new AfterHoursCheck();
        self::assertSame(3, $ah->evaluate($this->snap(html: '<script src="https://client.crisp.chat/l.js"></script>'))->points);
        self::assertSame(0, $ah->evaluate($this->snap(html: '<p>Sans assistant</p>'))->points);

        $ai = new AiReadabilityCheck();
        $aiFull = '<meta name="description" content="' . str_repeat('a', 90) . '"><script type="application/ld+json">{"@type":"Organization"}</script><h1>T</h1><h2>1</h2><h2>2</h2>';
        self::assertSame(4, $ai->evaluate($this->snap(html: $aiFull))->points);
        self::assertSame(1, $ai->evaluate($this->snap(html: '<h1>Seul titre</h1>'))->points);
        self::assertSame(0, $ai->evaluate($this->snap(html: '<html></html>'))->points);
    }

    /**
     * @param array<string, string> $headers
     */
    private function snap(
        string $url = 'https://example.com/',
        array $headers = [],
        string $html = '<html></html>',
        int $size = 10000,
        float $responseTime = 0.2,
        bool $hasSitemap = false,
        bool $httpRedirectsToHttps = true,
        string $robotsTxt = '',
    ): PageSnapshot {
        return new PageSnapshot(
            url: $url,
            statusCode: 200,
            headers: $headers,
            html: $html,
            size: $size,
            responseTime: $responseTime,
            redirects: 0,
            document: $this->parser->parse($html, $robotsTxt),
            hasSitemap: $hasSitemap,
            httpRedirectsToHttps: $httpRedirectsToHttps,
        );
    }
}
