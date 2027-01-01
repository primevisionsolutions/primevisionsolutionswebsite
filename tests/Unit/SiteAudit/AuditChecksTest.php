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
 * Vérifie que les 24 critères totalisent 100 points et chaque palier exact aux bornes.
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
            AuditPillar::Speed->value => 0, AuditPillar::Google->value => 0, AuditPillar::Security->value => 0,
            AuditPillar::Phone->value => 0, AuditPillar::Contact->value => 0,
        ];
        $codes = [];
        foreach ($checks as $check) {
            $codes[] = $check->code();
            $byPillar[$check->pillar()->value] += $check->maxPoints();
        }
        self::assertCount(24, array_unique($codes), 'Codes de critères dupliqués.');
        self::assertSame(['speed' => 20, 'google' => 25, 'security' => 20, 'phone' => 20, 'contact' => 15], $byPillar);
        self::assertSame(100, array_sum($byPillar));
    }

    public function testSpeedChecksExactThresholds(): void
    {
        $rt = new ResponseTimeCheck();
        foreach ([[0.42, 6], [0.43, 4], [0.85, 4], [0.86, 3], [1.2, 3], [1.21, 2], [1.6, 2], [1.61, 1]] as [$s, $pts]) {
            self::assertSame($pts, $rt->evaluate($this->snap(responseTime: $s))->points, "TTFB $s s");
        }
        $comp = new CompressionCheck();
        self::assertSame(4, $comp->evaluate($this->snap(headers: ['content-encoding' => 'br'], size: 50000))->points);
        self::assertSame(4, $comp->evaluate($this->snap(headers: [], size: 32767))->points);
        self::assertSame(0, $comp->evaluate($this->snap(headers: [], size: 32768))->points);

        $pw = new PageWeightCheck();
        foreach ([[130 * 1024, 4], [131 * 1024, 2], [320 * 1024, 2], [321 * 1024, 0]] as [$sz, $pts]) {
            self::assertSame($pts, $pw->evaluate($this->snap(size: $sz))->points, "Weight $sz");
        }
        $bc = new BrowserCacheCheck();
        self::assertSame(3, $bc->evaluate($this->snap(headers: ['cache-control' => 'public, max-age=3600']))->points);
        self::assertSame(3, $bc->evaluate($this->snap(headers: ['expires' => 'Wed, 21 Oct 2027 07:28:00 GMT']))->points);
        self::assertSame(1, $bc->evaluate($this->snap(headers: ['cache-control' => 'no-store', 'etag' => '"v1"']))->points);
        self::assertSame(1, $bc->evaluate($this->snap(headers: ['last-modified' => 'Tue, 01 Jan 2026 00:00:00 GMT']))->points);
        self::assertSame(0, $bc->evaluate($this->snap(headers: []))->points);

        $as = new AssetsCheck();
        $ok = '<head><script defer src="a.js"></script></head><body><picture><source type="image/webp" srcset="a.webp"><img src="a.jpg" alt="x"></picture></body>';
        self::assertSame(3, $as->evaluate($this->snap(html: $ok))->points);
        self::assertSame(2, $as->evaluate($this->snap(html: '<img src="a.jpg"><img src="b.webp">'))->points);
        self::assertSame(2, $as->evaluate($this->snap(html: '<head>' . str_repeat('<script src="b.js"></script>', 3) . '</head>'))->points);
        self::assertSame(0, $as->evaluate($this->snap(html: '<head>' . str_repeat('<script src="b.js"></script>', 4) . '</head>'))->points);
        self::assertSame(0, $as->evaluate($this->snap(html: '<img src="a.jpg"><img src="b.jpg"><img src="c.webp">'))->points);
    }

    public function testGoogleChecksExactThresholds(): void
    {
        $title = new TitleCheck();
        foreach ([[30, 5], [66, 5], [29, 3], [67, 3], [0, 0]] as [$len, $pts]) {
            $html = $len > 0 ? '<title>' . str_repeat('a', $len) . '</title>' : '<html></html>';
            self::assertSame($pts, $title->evaluate($this->snap(html: $html))->points, "Title len=$len");
        }
        $desc = new DescriptionCheck();
        foreach ([[110, 4], [168, 4], [109, 2], [169, 2], [0, 0]] as [$len, $pts]) {
            $html = $len > 0 ? '<meta name="description" content="' . str_repeat('d', $len) . '">' : '<html></html>';
            self::assertSame($pts, $desc->evaluate($this->snap(html: $html))->points, "Desc len=$len");
        }
        $head = new HeadingsCheck();
        self::assertSame(5, $head->evaluate($this->snap(html: '<h1>T</h1><h2>1</h2><h2>2</h2>'))->points);
        self::assertSame(3, $head->evaluate($this->snap(html: '<h1>T</h1><h2>1</h2>'))->points);
        self::assertSame(3, $head->evaluate($this->snap(html: '<h1>1</h1><h1>2</h1><h2>a</h2><h2>b</h2>'))->points);
        self::assertSame(0, $head->evaluate($this->snap(html: '<p>Rien</p>'))->points);

        $canon = new CanonicalLangCheck();
        $both = '<html lang="fr"><head><link rel="canonical" href="https://example.com/"></head></html>';
        self::assertSame(4, $canon->evaluate($this->snap(html: $both))->points);
        self::assertSame(2, $canon->evaluate($this->snap(html: '<html lang="fr"><head></head></html>'))->points);
        self::assertSame(2, $canon->evaluate($this->snap(html: '<html><head><link rel="canonical" href="https://example.com/"></head></html>'))->points);
        self::assertSame(0, $canon->evaluate($this->snap(html: '<html><head></head></html>'))->points);
        self::assertSame(0, $canon->evaluate($this->snap(html: '<html lang="fr"><head><link rel="canonical" href="https://example.com/"><meta name="robots" content="noindex"></head></html>'))->points);
        self::assertSame(0, $canon->evaluate($this->snap(headers: ['x-robots-tag' => 'noindex'], html: $both))->points);

        $sd = new StructuredDataCheck();
        $ld = '<script type="application/ld+json">{"@type":"Organization"}</script>';
        $og = '<meta property="og:title" content="T"><meta property="og:description" content="D"><meta property="og:image" content="I">';
        self::assertSame(4, $sd->evaluate($this->snap(html: $ld . $og))->points);
        self::assertSame(2, $sd->evaluate($this->snap(html: $ld))->points);
        self::assertSame(2, $sd->evaluate($this->snap(html: '<meta property="og:title" content="T">'))->points);
        self::assertSame(0, $sd->evaluate($this->snap(html: '<html></html>'))->points);

        $sm = new SitemapCheck();
        self::assertSame(3, $sm->evaluate($this->snap(hasSitemap: true))->points);
        self::assertSame(0, $sm->evaluate($this->snap(hasSitemap: false))->points);
    }

    public function testSecurityChecksExactThresholds(): void
    {
        $https = new HttpsCheck();
        self::assertSame(6, $https->evaluate($this->snap(url: 'https://example.com/', httpRedirectsToHttps: true))->points);
        self::assertSame(4, $https->evaluate($this->snap(url: 'https://example.com/', httpRedirectsToHttps: false))->points);
        self::assertSame(0, $https->evaluate($this->snap(url: 'http://example.com/'))->points);

        $sh = new SecurityHeadersCheck();
        $all = [
            'strict-transport-security' => 'max-age=31536000',
            'content-security-policy' => "default-src 'self'",
            'x-content-type-options' => 'nosniff',
            'x-frame-options' => 'DENY',
            'referrer-policy' => 'no-referrer',
        ];
        self::assertSame(6, $sh->evaluate($this->snap(headers: $all))->points);
        self::assertSame(4, $sh->evaluate($this->snap(headers: array_slice($all, 0, 4, true)))->points);
        self::assertSame(3, $sh->evaluate($this->snap(headers: array_slice($all, 0, 3, true)))->points);
        self::assertSame(2, $sh->evaluate($this->snap(headers: array_slice($all, 0, 2, true)))->points);
        self::assertSame(1, $sh->evaluate($this->snap(headers: array_slice($all, 0, 1, true)))->points);
        self::assertSame(0, $sh->evaluate($this->snap(headers: []))->points);
        self::assertSame(2, $sh->evaluate($this->snap(headers: ['content-security-policy' => "frame-ancestors 'none'"]))->points);

        $sv = new ServerVersionCheck();
        self::assertSame(3, $sv->evaluate($this->snap(headers: ['server' => 'nginx']))->points);
        self::assertSame(0, $sv->evaluate($this->snap(headers: ['server' => 'nginx/1.24.0']))->points);
        self::assertSame(0, $sv->evaluate($this->snap(headers: ['x-powered-by' => 'PHP/8.5']))->points);

        $lp = new LegalPagesCheck();
        self::assertSame(5, $lp->evaluate($this->snap(html: '<a href="/mentions-legales">Mentions</a><a href="/confidentialite">Conf</a>'))->points);
        self::assertSame(3, $lp->evaluate($this->snap(html: '<a href="/mentions-legales">Mentions</a>'))->points);
        self::assertSame(3, $lp->evaluate($this->snap(html: '<a href="/confidentialite">Conf</a>'))->points);
        self::assertSame(0, $lp->evaluate($this->snap(html: '<a href="/">Accueil</a>'))->points);
    }

    public function testPhoneChecksExactThresholds(): void
    {
        $vp = new ViewportCheck();
        self::assertSame(5, $vp->evaluate($this->snap(html: '<meta name="viewport" content="width=device-width, initial-scale=1">'))->points);
        self::assertSame(0, $vp->evaluate($this->snap(html: '<html></html>'))->points);

        $alt = new ImageAltCheck();
        self::assertSame(5, $alt->evaluate($this->snap(html: '<p>Sans image</p>'))->points);
        foreach ([[9, 10, 5], [8, 10, 3], [6, 10, 3], [5, 10, 2], [3, 10, 2], [2, 10, 1], [1, 10, 1], [0, 2, 0]] as [$ok, $tot, $pts]) {
            $html = str_repeat('<img src="a.jpg" alt="ok">', $ok) . str_repeat('<img src="b.jpg">', $tot - $ok);
            self::assertSame($pts, $alt->evaluate($this->snap(html: $html))->points, "Alt $ok/$tot");
        }
        $ls = new LayoutStabilityCheck();
        self::assertSame(4, $ls->evaluate($this->snap(html: '<p>Sans image</p>'))->points);
        foreach ([[4, 5, 4], [3, 5, 2], [2, 5, 2], [1, 5, 0], [0, 2, 0]] as [$ok, $tot, $pts]) {
            $html = str_repeat('<img src="a.jpg" width="10" height="10">', $ok) . str_repeat('<img src="b.jpg">', $tot - $ok);
            self::assertSame($pts, $ls->evaluate($this->snap(html: $html))->points, "Stability $ok/$tot");
        }
        $lm = new LandmarksCheck();
        self::assertSame(4, $lm->evaluate($this->snap(html: '<header></header><nav></nav><main></main>'))->points);
        self::assertSame(2, $lm->evaluate($this->snap(html: '<header></header><nav></nav><footer></footer>'))->points);
        self::assertSame(2, $lm->evaluate($this->snap(html: '<header></header><main></main>'))->points);
        self::assertSame(0, $lm->evaluate($this->snap(html: '<main></main>'))->points);
        self::assertSame(0, $lm->evaluate($this->snap(html: '<div></div>'))->points);

        $fav = new FaviconCheck();
        self::assertSame(2, $fav->evaluate($this->snap(html: '<link rel="icon" href="/favicon.ico">'))->points);
        self::assertSame(0, $fav->evaluate($this->snap(html: '<html></html>'))->points);
    }

    public function testContactChecksExactThresholds(): void
    {
        $cta = new ContactCtaCheck();
        self::assertSame(5, $cta->evaluate($this->snap(html: '<a href="/contact">Contact</a><a href="/devis">Devis</a><form></form>'))->points);
        self::assertSame(3, $cta->evaluate($this->snap(html: '<a href="/contact">Contact</a><form></form>'))->points);
        self::assertSame(3, $cta->evaluate($this->snap(html: '<a href="/contact">Contact</a><a href="/devis">Devis</a>'))->points);
        self::assertSame(3, $cta->evaluate($this->snap(html: '<form></form>'))->points);
        self::assertSame(0, $cta->evaluate($this->snap(html: '<a href="https://facebook.com/contact">Contact</a>'))->points);
        self::assertSame(0, $cta->evaluate($this->snap(html: '<p>Rien</p>'))->points);

        $dc = new DirectContactCheck();
        self::assertSame(3, $dc->evaluate($this->snap(html: '<a href="mailto:a@example.com">Mail</a>'))->points);
        self::assertSame(3, $dc->evaluate($this->snap(html: '<a href="tel:+33102030405">Tel</a>'))->points);
        self::assertSame(0, $dc->evaluate($this->snap(html: '<p>Sans lien</p>'))->points);

        $ah = new AfterHoursCheck();
        self::assertSame(3, $ah->evaluate($this->snap(html: '<script src="https://client.crisp.chat/l.js"></script>'))->points);
        self::assertSame(3, $ah->evaluate($this->snap(html: '<div class="pvs-chat"></div>'))->points);
        self::assertSame(0, $ah->evaluate($this->snap(html: '<p>Sans assistant</p>'))->points);

        $ai = new AiReadabilityCheck();
        $ld = '<script type="application/ld+json">{"@type":"Organization"}</script>';
        $desc = '<meta name="description" content="' . str_repeat('a', 80) . '">';
        self::assertSame(4, $ai->evaluate($this->snap(html: $ld . $desc . '<h1>T</h1><h2>1</h2><h2>2</h2>'))->points);
        self::assertSame(3, $ai->evaluate($this->snap(html: $ld . '<h1>T</h1>'))->points);
        self::assertSame(2, $ai->evaluate($this->snap(html: $ld))->points);
        self::assertSame(2, $ai->evaluate($this->snap(html: $desc . '<h2>1</h2><h2>2</h2>'))->points);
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
        return new PageSnapshot($url, 200, $headers, $html, $size, $responseTime, 0, $this->parser->parse($html, $robotsTxt), $hasSitemap, $httpRedirectsToHttps);
    }
}
