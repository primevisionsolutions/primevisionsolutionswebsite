<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Core\Security\RateLimiter;
use App\Core\Session\Session;
use App\Shared\Security\ClientKey;
use App\SiteAudit\Dto\AuditedCheck;
use App\SiteAudit\Dto\AuditReport;
use App\SiteAudit\Service\ReportSigner;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Vérifie /simulateur-pdf et /audit-pdf : PDF valide, données manquantes ou falsifiées, CSRF absent et limite dépassée.
 */
final class PdfEndpointsTest extends FunctionalTestCase
{
    private const array JSON_HEADERS = ['accept' => 'application/json'];

    protected function setUp(): void
    {
        $this->bootKernel([
            'AUDIT_SIGNING_KEY' => str_repeat('a', 64),
        ]);
        $this->clearRateLimits();
    }

    protected function tearDown(): void
    {
        $this->clearRateLimits();
    }

    public function testEstimatePdfNormalInvalidCsrfAndRateLimit(): void
    {
        $token = $this->csrfToken('estimate_pdf');
        $valid = [
            '_form' => 'estimate_pdf',
            '_token' => $token,
            'service' => 'web',
            'palier' => '0',
            'elements' => '6',
        ];

        $ok = $this->post('/simulateur-pdf', $valid, '', self::JSON_HEADERS);
        self::assertSame(200, $ok->statusCode());
        self::assertSame('application/pdf', $ok->headers()['Content-Type'] ?? null);
        self::assertSame('private, no-store', $ok->headers()['Cache-Control'] ?? null);
        self::assertSame('nosniff', $ok->headers()['X-Content-Type-Options'] ?? null);
        self::assertMatchesRegularExpression('/^attachment; filename="[^"]+\.pdf"$/', $ok->headers()['Content-Disposition'] ?? '');
        self::assertStringStartsWith('%PDF-', $ok->content());

        $missing = $valid;
        unset($missing['service']);
        self::assertSame(422, $this->post('/simulateur-pdf', $missing, '', self::JSON_HEADERS)->statusCode());

        $tampered = array_merge($valid, ['service' => 'service-inconnu']);
        self::assertSame(422, $this->post('/simulateur-pdf', $tampered, '', self::JSON_HEADERS)->statusCode());

        $noCsrf = $valid;
        unset($noCsrf['_token']);
        self::assertSame(403, $this->post('/simulateur-pdf', $noCsrf, '', self::JSON_HEADERS)->statusCode());

        $tooLarge = $this->post('/simulateur-pdf', $valid, str_repeat('x', 131073), array_merge(self::JSON_HEADERS, ['content-length' => '131073']));
        self::assertSame(413, $tooLarge->statusCode());

        $this->exhaustRateLimit('estimate_pdf_session', 'estimate_pdf', 25);
        self::assertSame(429, $this->post('/simulateur-pdf', $valid, '', self::JSON_HEADERS)->statusCode());
    }

    public function testEstimatePdfIpRateLimit(): void
    {
        $token = $this->csrfToken('estimate_pdf');
        $this->exhaustIpRateLimit('estimate_pdf_ip', 'estimate_pdf', '127.0.0.1', 35);
        $res = $this->post('/simulateur-pdf', [
            '_form' => 'estimate_pdf',
            '_token' => $token,
            'service' => 'web',
            'palier' => '0',
            'elements' => '6',
        ], '', self::JSON_HEADERS);
        self::assertSame(429, $res->statusCode());
    }

    public function testAuditPdfNormalInvalidCsrfAndRateLimit(): void
    {
        $token = $this->csrfToken('audit_run');
        $signed = $this->buildSignedReport();
        $valid = [
            '_form' => 'audit_run',
            '_token' => $token,
            'report_json' => $signed['json'],
            'report_signature' => $signed['signature'],
        ];

        $ok = $this->post('/audit-pdf', $valid, '', self::JSON_HEADERS);
        self::assertSame(200, $ok->statusCode());
        self::assertSame('application/pdf', $ok->headers()['Content-Type'] ?? null);
        self::assertSame('private, no-store', $ok->headers()['Cache-Control'] ?? null);
        self::assertSame('nosniff', $ok->headers()['X-Content-Type-Options'] ?? null);
        self::assertMatchesRegularExpression('/^attachment; filename="[^"]+\.pdf"$/', $ok->headers()['Content-Disposition'] ?? '');
        self::assertStringStartsWith('%PDF-', $ok->content());

        $empty = ['_form' => 'audit_run', '_token' => $token, 'report_json' => '', 'report_signature' => ''];
        self::assertSame(422, $this->post('/audit-pdf', $empty, '', self::JSON_HEADERS)->statusCode());

        $badSig = array_merge($valid, ['report_signature' => str_repeat('0', 64)]);
        self::assertSame(422, $this->post('/audit-pdf', $badSig, '', self::JSON_HEADERS)->statusCode());

        $badJson = array_merge($valid, ['report_json' => str_replace('"score":80', '"score":99', $signed['json'])]);
        self::assertSame(422, $this->post('/audit-pdf', $badJson, '', self::JSON_HEADERS)->statusCode());

        $expired = $this->buildSignedReport((new DateTimeImmutable('-25 hours', new DateTimeZone('UTC')))->format(DATE_ATOM));
        self::assertSame(422, $this->post('/audit-pdf', [
            '_form' => 'audit_run',
            '_token' => $token,
            'report_json' => $expired['json'],
            'report_signature' => $expired['signature'],
        ], '', self::JSON_HEADERS)->statusCode());

        $noCsrf = $valid;
        unset($noCsrf['_token']);
        self::assertSame(403, $this->post('/audit-pdf', $noCsrf, '', self::JSON_HEADERS)->statusCode());

        $this->exhaustRateLimit('audit_pdf_session', 'audit_pdf', 25);
        self::assertSame(429, $this->post('/audit-pdf', $valid, '', self::JSON_HEADERS)->statusCode());
    }

    public function testAuditPdfIpRateLimit(): void
    {
        $token = $this->csrfToken('audit_run');
        $signed = $this->buildSignedReport();
        $this->exhaustIpRateLimit('audit_pdf_ip', 'audit_pdf', '127.0.0.1', 35);
        $res = $this->post('/audit-pdf', [
            '_form' => 'audit_run',
            '_token' => $token,
            'report_json' => $signed['json'],
            'report_signature' => $signed['signature'],
        ], '', self::JSON_HEADERS);
        self::assertSame(429, $res->statusCode());
    }

    /**
     * @return array{json: string, signature: string}
     */
    private function buildSignedReport(?string $auditedAt = null): array
    {
        $report = new AuditReport(
            version: AuditReport::VERSION,
            url: 'https://example.com/',
            host: 'example.com',
            auditedAt: $auditedAt ?? (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
            score: 80,
            domains: [
                ['code' => 'speed', 'label' => 'Vitesse', 'points' => 16, 'max' => 20],
            ],
            checks: [
                new AuditedCheck('response_time', 'speed', 4, 4, '0,3 s'),
            ],
        );

        return $this->container->get(ReportSigner::class)->sign($report);
    }

    private function exhaustRateLimit(string $bucket, string $action, int $max): void
    {
        $sessionId = $this->container->get(Session::class)->id();
        $key = $this->container->get(ClientKey::class)->fromSession($sessionId, $action);
        $limiter = $this->container->get(RateLimiter::class);

        for ($i = 0; $i < $max; $i++) {
            $limiter->consume($bucket, $key);
        }
    }

    private function exhaustIpRateLimit(string $bucket, string $action, string $ip, int $max): void
    {
        $key = $this->container->get(ClientKey::class)->fromIp($ip, $action);
        $limiter = $this->container->get(RateLimiter::class);

        for ($i = 0; $i < $max; $i++) {
            $limiter->consume($bucket, $key);
        }
    }
}
