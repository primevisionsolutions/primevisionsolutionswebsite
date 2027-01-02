<?php

declare(strict_types=1);

namespace App\Tests\Unit\SiteAudit;

use App\SiteAudit\Check\AssetsCheck;
use App\SiteAudit\Check\ContactCtaCheck;
use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\PageSnapshot;
use App\SiteAudit\Service\PageDocumentFactory;
use PHPUnit\Framework\TestCase;

/**
 * Chaque contrôle reste utilisable quand la page n'a pas pu être analysée.
 */
final class CheckEdgesTest extends TestCase
{
    public function testOrdinaryExternalLinksAndEmptyImagesAreHandled(): void
    {
        $document = (new PageDocumentFactory())->parse(
            '<html><body><a href="https://autre.fr/contact">Contact</a><img src=""><img src="data:image/svg+xml,x"></body></html>',
            '',
        );
        $page = new PageSnapshot('https://a.fr/', 200, [], '', 0, 0.1, 0, $document, false, false);

        self::assertSame(3, (new ContactCtaCheck())->evaluate($page)->points);
        self::assertSame(3, (new AssetsCheck())->evaluate($page)->points);
    }

    public function testEveryCheckAcceptsAPageWithoutDocument(): void
    {
        $page = new PageSnapshot(
            url: 'https://a.fr/',
            statusCode: 200,
            headers: [],
            html: '',
            size: 0,
            responseTime: 0.1,
            redirects: 0,
            document: null,
            hasSitemap: false,
            httpRedirectsToHttps: false,
        );

        foreach (glob(dirname(__DIR__, 3) . '/src/SiteAudit/Check/*.php') ?: [] as $file) {
            $class = 'App\\SiteAudit\\Check\\' . basename($file, '.php');
            $check = new $class();
            self::assertInstanceOf(AuditCheckInterface::class, $check);
            $result = $check->evaluate($page);
            self::assertGreaterThanOrEqual(0, $result->points);
            self::assertLessThanOrEqual($check->maxPoints(), $result->points);
        }
    }
}
