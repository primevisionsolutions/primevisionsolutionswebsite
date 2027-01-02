<?php

declare(strict_types=1);

namespace App\Tests\Functional\SiteAudit;

use App\Core\Cache\FileCache;
use App\Core\Config\Config;
use App\Core\Log\Logger;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\CsrfTokens;
use App\Core\View\ViewFactory;
use App\Shared\Pdf\PdfRenderer;
use App\SiteAudit\Dto\AuditReport;
use App\SiteAudit\Http\AuditFetchException;
use App\SiteAudit\Http\SafeHttpFetcher;
use App\SiteAudit\Http\UrlNormalizer;
use App\SiteAudit\Service\AuditPdf;
use App\SiteAudit\Service\PageDocumentFactory;
use App\SiteAudit\Service\ReportCache;
use App\SiteAudit\Service\ReportSigner;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\FakeWeb;
use App\Tests\Support\Fakes;
use ReflectionProperty;
use RuntimeException;

final class AuditFlowTest extends FunctionalTestCase
{
    private const array JSON = ['Accept' => 'application/json'];

    private FakeWeb $web;

    protected function setUp(): void
    {
        $this->bootKernel(['AUDIT_SIGNING_KEY' => str_repeat('a', 64)]);
        $this->clearRateLimits();
        $this->web = new FakeWeb();
        $this->web->install();
        $this->forgetReports();
    }

    protected function tearDown(): void
    {
        Fakes::reset();
        $this->clearRateLimits();
    }

    /** Les rapports sont gardés cinq minutes : chaque test repart d'un cache vide. */
    private function forgetReports(): void
    {
        $files = (new ReflectionProperty(ReportCache::class, 'cache'))->getValue($this->container->get(ReportCache::class));
        $dir = (new ReflectionProperty(FileCache::class, 'cacheDir'))->getValue($files);
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }
    }

    private function richPage(): string
    {
        return '<!DOCTYPE html><html lang="fr"><head><title>Boulangerie Martin, pains au levain à Lyon</title>'
            . '<meta name="description" content="Une description assez longue pour être jugée correcte par le contrôle des métadonnées du site.">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta property="og:title" content="t"><meta property="og:description" content="d"><meta property="og:image" content="i">'
            . '<link rel="canonical" href="https://exemple.fr/"><link rel="icon" href="/f.svg">'
            . '<script type="application/ld+json">{"@type":"Organization"}</script></head>'
            . '<body><header><nav><a href="/contact">Contact</a><a href="https://facebook.com/x">Facebook</a></nav></header><main><h1>Pain</h1><h2>Four</h2>'
            . '<picture><source type="image/webp" srcset="a.webp"><img src="a.jpg" alt="a" width="1" height="1"></picture>'
            . '<form><button>Demander un devis</button><input type="submit" value="Réserver"></form>'
            . '<iframe src="https://client.crisp.chat/x"></iframe></main><footer>pied</footer></body></html>';
    }

    private function servesRichSite(string $host = 'exemple.fr'): void
    {
        $this->web->pages = [
            "https://$host/" => ['body' => $this->richPage(), 'headers' => ['Content-Type: text/html', 'Strict-Transport-Security: max-age=1', 'X-A: 1', 'X-A: 2']],
            "https://$host/robots.txt" => ['body' => 'User-agent: *'],
            "https://$host/sitemap.xml" => ['body' => '<urlset></urlset>'],
            "http://$host/" => ['status' => 301, 'headers' => ["Location: https://$host/", 'Location: https://autre.fr/']],
        ];
    }

    private function analyse(string $url, string $ip = '127.0.0.1'): \App\Core\Http\Response
    {
        return $this->post('/audit-run', ['url' => $url], '', self::JSON + ['X-CSRF-Token' => $this->csrfToken('audit_run')], $ip);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(\App\Core\Http\Response $response): array
    {
        return (array) json_decode($response->content(), true);
    }

    public function testRunThenRequestAReviewAndDownloadThePdf(): void
    {
        $this->servesRichSite();
        $response = $this->analyse('exemple.fr');
        self::assertSame(200, $response->statusCode(), $response->content());
        $data = $this->json($response);
        self::assertSame('exemple.fr', $data['report']['host']);
        self::assertGreaterThan(50, $data['report']['score']);

        // La seconde analyse vient du cache : aucune nouvelle requête.
        $count = count($this->web->requested);
        self::assertSame(200, $this->analyse('exemple.fr')->statusCode());
        self::assertCount($count, $this->web->requested);

        $token = $this->csrfToken('audit_pdf');
        $signed = ['report_json' => $data['report_json'], 'report_signature' => $data['report_signature']];
        $pdf = $this->post('/audit-pdf', ['_form' => 'audit_pdf', '_token' => $token] + $signed, '', self::JSON);
        self::assertSame(200, $pdf->statusCode(), $pdf->content());
        self::assertStringStartsWith('%PDF-', $pdf->content());
        self::assertSame(422, $this->post('/audit-pdf', ['_form' => 'audit_pdf', '_token' => $token], '', self::JSON)->statusCode());

        $lead = [
            '_form' => 'audit_lead', '_token' => $this->csrfToken('audit_lead'), 'url' => 'https://exemple.fr', 'nom' => 'Camille',
            'email' => 'camille@example.invalid', 'entreprise' => 'Martin', 'telephone' => '06 12 34 56 78',
            'objectif' => "Plus de\r\ndemandes", 'consentement' => '1',
        ] + $signed;
        $ok = $this->post('/audit-lead', $lead, '', self::JSON);
        self::assertSame(200, $ok->statusCode(), $ok->content());
        self::assertTrue($this->json($ok)['ok']);

        // Rapport d'un autre site ou adresse illisible : la demande part sans rapport.
        $this->clearRateLimits();
        self::assertSame(200, $this->post('/audit-lead', ['url' => 'https://autre.fr'] + $lead, '', self::JSON)->statusCode());
        self::assertSame(200, $this->post('/audit-lead', ['report_json' => '', 'report_signature' => ''] + $lead, '', self::JSON)->statusCode());
        self::assertSame(422, $this->post('/audit-lead', ['report_signature' => 'faux'] + $lead, '', self::JSON)->statusCode());
        self::assertSame(422, $this->post('/audit-lead', ['email' => 'x'] + $lead, '', self::JSON)->statusCode());

        // Sans JavaScript : retour à la page avec un message.
        self::assertSame(303, $this->post('/audit-lead', $lead)->statusCode());
        self::assertSame(303, $this->post('/audit-lead', ['email' => 'x'] + $lead)->statusCode());
        self::assertSame(200, $this->post('/audit-lead', ['website' => 'robot'] + $lead, '', self::JSON)->statusCode());

        $this->clearRateLimits();
        $this->exhaustRateLimit('audit_lead_session', 'audit_lead', 6);
        self::assertSame(429, $this->post('/audit-lead', $lead, '', self::JSON)->statusCode());
    }

    public function testLeadWhenTheHumanCheckFailsAndWhenNothingNeedsFixing(): void
    {
        $this->bootKernel(['AUDIT_SIGNING_KEY' => str_repeat('a', 64), 'TURNSTILE_SITE_KEY' => 'k', 'TURNSTILE_SECRET' => 's']);
        $post = ['_form' => 'audit_lead', '_token' => $this->csrfToken('audit_lead')];
        self::assertSame(422, $this->post('/audit-lead', $post, '', self::JSON)->statusCode());

        $this->bootKernel(['AUDIT_SIGNING_KEY' => str_repeat('a', 64)]);
        $signed = $this->container->get(ReportSigner::class)->sign(new AuditReport(
            AuditReport::VERSION, 'https://exemple.fr/', 'exemple.fr', gmdate('c'), 100, [], [],
        ));
        $lead = [
            '_form' => 'audit_lead', '_token' => $this->csrfToken('audit_lead'), 'url' => 'exemple.fr', 'nom' => 'C',
            'email' => 'c@example.invalid', 'consentement' => '1', 'report_json' => $signed['json'], 'report_signature' => $signed['signature'],
        ];
        self::assertSame(200, $this->post('/audit-lead', $lead, '', self::JSON)->statusCode());
    }

    public function testRunRefusals(): void
    {
        self::assertSame(422, $this->analyse(' ')->statusCode());
        self::assertSame(422, $this->analyse('ftp://x.fr')->statusCode());
        $json = $this->post('/audit-run', [], (string) json_encode(['url' => 'x']), self::JSON + ['Content-Type' => 'application/json', 'X-CSRF-Token' => $this->csrfToken('audit_run')]);
        self::assertSame(422, $json->statusCode());
        self::assertSame(422, $this->post('/audit-run', [], '', self::JSON + ['X-CSRF-Token' => $this->csrfToken('audit_run')])->statusCode());

        $this->exhaustIpRateLimit('audit_run_ip', 'audit_run', '127.0.0.1', 15);
        self::assertSame(429, $this->analyse('exemple.fr')->statusCode());
    }

    public function testRunWithoutSigningKeyFailsCleanly(): void
    {
        $this->bootKernel(['AUDIT_SIGNING_KEY' => '']);
        $this->servesRichSite('sanscle.fr');

        self::assertSame(500, $this->analyse('sanscle.fr')->statusCode());
    }

    public function testPdfLimitAndFailure(): void
    {
        $token = $this->csrfToken('audit_pdf');
        $signed = $this->container->get(ReportSigner::class)->sign(new AuditReport(
            AuditReport::VERSION, 'https://exemple.fr/', '--', gmdate('c'), 10, [['code' => 'x', 'label' => 'X', 'points' => 1, 'max' => 2]], [],
        ));
        $post = ['_form' => 'audit_pdf', '_token' => $token, 'report_json' => $signed['json'], 'report_signature' => $signed['signature']];
        self::assertStringContainsString('audit-site-', $this->post('/audit-pdf', $post)->headers()['Content-Disposition']);

        // Un gabarit introuvable fait échouer la composition : l'erreur reste propre.
        $this->bootKernel(['AUDIT_SIGNING_KEY' => str_repeat('a', 64)]);
        $empty = new ViewFactory(sys_get_temp_dir(), new UrlGenerator([]), $this->container->get(CsrfTokens::class), 'local', '', []);
        $this->container->factory(PdfRenderer::class, static fn (): PdfRenderer => new PdfRenderer($empty, sys_get_temp_dir(), sys_get_temp_dir()));
        $post['_token'] = $this->csrfToken('audit_pdf');
        self::assertSame(500, $this->post('/audit-pdf', $post, '', self::JSON)->statusCode());

        $this->exhaustRateLimit('audit_pdf_session', 'audit_pdf', 25);
        self::assertSame(429, $this->post('/audit-pdf', $post, '', self::JSON)->statusCode());
    }

    public function testPageKeepsTheAddressTyped(): void
    {
        self::assertStringContainsString('exemple.fr', $this->get('/audit-gratuit', ['url' => 'exemple.fr'])->content());
    }

    public function testFetcherFollowsRedirects(): void
    {
        $fetcher = $this->container->get(SafeHttpFetcher::class);
        $this->web->pages = [
            'https://a.fr/d/p' => ['status' => 302, 'headers' => ['Location: q']],
            'https://a.fr/d/q' => ['status' => 302, 'headers' => ['Location: ?z=1']],
            'https://a.fr/d/q?z=1' => ['status' => 307, 'headers' => ['Location: /r']],
            'https://a.fr/r' => ['status' => 308, 'headers' => ['Location: //b.fr/s']],
            'https://b.fr/s' => ['body' => str_repeat('x', 200000), 'errno' => CURLE_WRITE_ERROR, 'transfer' => 0.0],
        ];

        $result = $fetcher->get('https://a.fr/d/p', 7, 100000, 5);

        self::assertSame('https://b.fr/s', $result->finalUrl);
        self::assertSame(100000, $result->size);
        self::assertSame(4, $result->redirects);
        self::assertSame(0.4, $result->responseTime);
    }

    public function testFetcherErrors(): void
    {
        $fetcher = $this->container->get(SafeHttpFetcher::class);
        $key = static function (callable $call): string {
            try {
                $call();
            } catch (AuditFetchException $exception) {
                return $exception->errorKey;
            }

            return '';
        };
        $this->web->pages = [
            'https://a.fr/sans-cible' => ['status' => 301],
            'https://a.fr/boucle' => ['status' => 301, 'headers' => ['Location: /boucle']],
            'https://a.fr/privee' => ['status' => 301, 'headers' => ['Location: http://127.0.0.1/']],
            'https://a.fr/lent' => ['errno' => CURLE_OPERATION_TIMEDOUT, 'status' => 0],
            'https://a.fr/coupe' => ['errno' => CURLE_COULDNT_CONNECT, 'status' => 0],
            'https://a.fr/rebond' => ['ip' => '10.0.0.1'],
            'https://a.fr/port' => ['status' => 301, 'headers' => ['Location: http://a.fr:8080/']],
        ];

        self::assertSame('injoignable', $key(fn () => $fetcher->get('https://a.fr/sans-cible')));
        self::assertSame('injoignable', $key(fn () => $fetcher->get('https://a.fr/boucle', 7, 1000, 2)));
        self::assertSame('adresse_privee', $key(fn () => $fetcher->get('https://a.fr/privee')));
        self::assertSame('url_invalide', $key(fn () => $fetcher->get('ftp://a.fr')));
        self::assertSame('delai', $key(fn () => $fetcher->get('https://a.fr/lent')));
        self::assertSame('injoignable', $key(fn () => $fetcher->get('https://a.fr/coupe')));
        self::assertSame('adresse_privee', $key(fn () => $fetcher->get('https://a.fr/rebond')));
        self::assertSame('adresse_privee', $key(fn () => $fetcher->get('https://hote.local/')));

        self::assertSame('injoignable', $key(fn () => $fetcher->get('https://a.fr/port')));
        self::assertSame('injoignable', $key(fn () => $fetcher->get('https://a.fr/', 7, 1000, -1)));

        Fakes::set('App\\SiteAudit\\Http\\curl_init', static fn (): bool => false);
        self::assertSame('injoignable', $key(fn () => $fetcher->get('https://a.fr/')));
        Fakes::set('App\\SiteAudit\\Http\\function_exists', static fn (): bool => false);
        self::assertSame('injoignable', $key(fn () => $fetcher->get('https://a.fr/')));
    }

    public function testFetcherGivesUpWhenTheTimeIsSpent(): void
    {
        $this->web->pages = ['https://a.fr/' => ['status' => 301, 'headers' => ['Location: /b']]];
        Fakes::set('App\\Shared\\Security\\gethostbynamel', static function (): array {
            usleep(1_100_000);

            return ['93.184.216.34'];
        });

        $this->expectException(AuditFetchException::class);
        $this->expectExceptionMessage('delai');
        $this->container->get(SafeHttpFetcher::class)->get('https://a.fr/', 1);
    }

    public function testPageProbeFallsBackAndRejectsWhatIsNotHtml(): void
    {
        // Sans protocole et sans HTTPS : nouvel essai en HTTP, ni sitemap ni robots.
        $this->web->pages = [
            'https://vieux.fr/' => ['errno' => CURLE_COULDNT_CONNECT, 'status' => 0],
            'http://vieux.fr/' => ['body' => '<html><body>ancien</body></html>'],
            'http://vieux.fr/robots.txt' => ['errno' => CURLE_COULDNT_CONNECT, 'status' => 0],
            'http://vieux.fr/sitemap.xml' => ['errno' => CURLE_COULDNT_CONNECT, 'status' => 0],
        ];
        self::assertSame(200, $this->analyse('vieux.fr')->statusCode());

        $this->web->pages = [
            'https://pdf.fr/' => ['body' => '%PDF', 'headers' => ['Content-Type: application/pdf']],
            'https://vide.fr/' => ['body' => ' '],
            'https://panne.fr/' => ['errno' => CURLE_COULDNT_CONNECT, 'status' => 0],
        ];
        foreach (['https://pdf.fr', 'https://vide.fr', 'https://panne.fr'] as $url) {
            self::assertSame(422, $this->analyse($url)->statusCode(), $url);
        }

        // Sitemap absent et redirection HTTP impossible.
        $this->web->pages = [
            'https://seul.fr/' => ['body' => '<html><body>x</body></html>'],
            'http://seul.fr/' => ['errno' => CURLE_COULDNT_CONNECT, 'status' => 0],
        ];
        self::assertSame(200, $this->analyse('https://seul.fr')->statusCode());
    }

    public function testSignerRefusals(): void
    {
        $signer = $this->container->get(ReportSigner::class);
        $logger = $this->container->get(Logger::class);
        $key = str_repeat('a', 64);
        $sign = static fn (string $json): string => hash_hmac('sha256', $json, $key);
        $report = fn (string $date, string $url = 'u'): AuditReport => new AuditReport(AuditReport::VERSION, $url, 'h', $date, 1, [], []);

        self::assertNull($signer->verify('', 'x'));
        self::assertNull($signer->verify('{', $sign('{')));
        self::assertNull($signer->verify('5', $sign('5')));
        self::assertNull($signer->verify('{}', $sign('{}')));
        foreach (['2000-01-01T00:00:00+00:00', 'pas une date'] as $date) {
            $signed = $signer->sign($report($date));
            self::assertNull($signer->verify($signed['json'], $signed['signature']));
        }

        $without = new ReportSigner(new Config([]), $logger);
        self::assertNull($without->verify('{}', 'x'));
        foreach ([fn () => $without->sign($report('d')), fn () => $signer->sign($report('d', str_repeat('u', 70000)))] as $call) {
            try {
                $call();
                self::fail('Une erreur était attendue.');
            } catch (RuntimeException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function testReportRejectsDamagedData(): void
    {
        $valid = ['version' => AuditReport::VERSION, 'url' => 'u', 'host' => 'h', 'audited_at' => 'd', 'score' => 1, 'domains' => [], 'checks' => []];
        self::assertNotNull(AuditReport::fromArray($valid));
        self::assertNull(AuditReport::fromArray(['domains' => [['code' => 1]]] + $valid));
        self::assertNull(AuditReport::fromArray(['checks' => ['x']] + $valid));
        self::assertNull(AuditReport::fromArray(['checks' => [['code' => 1]]] + $valid));

        $pdf = $this->container->get(AuditPdf::class)->generate(new AuditReport(AuditReport::VERSION, 'u', 'h', 'pas une date', 1, [], []), 'fr');
        self::assertStringContainsString(gmdate('Y-m-d'), $pdf['filename']);
    }

    public function testIpv6SitesSitemapAndOddPages(): void
    {
        Fakes::set('App\\Shared\\Security\\gethostbynamel', static fn (): bool => false);
        Fakes::set('App\\Shared\\Security\\dns_get_record', static fn (): array => [['ipv6' => '2606:2800:220:1::1']]);
        $this->web->pages = ['https://six.fr/' => ['ip' => '2606:2800:220:1::1', 'body' => 'ok']];
        self::assertSame(200, $this->container->get(SafeHttpFetcher::class)->get('https://six.fr/')->statusCode);

        self::assertStringContainsString('/audit-gratuit', $this->get('/sitemap.xml')->content());
        self::assertSame(200, $this->get('/audit-gratuit', ['url' => ['tableau']])->statusCode());
    }

    public function testDocumentsAndNormalizer(): void
    {
        $factory = new PageDocumentFactory();
        $page = $factory->parse('<html><head><link rel="preload" href=""></head><body><div><img src="a.jpg"></div>'
            . '<picture><source type="image/jpeg" srcset="b.jpg"><img src="b.jpg"></picture></body></html>', '');
        self::assertFalse($page->images[0]['hasModernSource']);
        self::assertFalse($page->images[1]['hasModernSource']);
        self::assertNull($factory->parse('', 'robots')->dom);

        $normalizer = new UrlNormalizer();
        foreach (['https://', 'https://u:p@a.fr', 'http:///x', 'a.fr:8080', 'https://a.fr/' . str_repeat('a', 3000), "a\x01.fr", 'https://./x', 'https://' . str_repeat('a', 260) . '.fr', 'a_b.fr'] as $url) {
            try {
                $normalizer->normalize($url);
                self::fail($url);
            } catch (AuditFetchException $exception) {
                self::assertSame('url_invalide', $exception->errorKey);
            }
        }
    }
}
