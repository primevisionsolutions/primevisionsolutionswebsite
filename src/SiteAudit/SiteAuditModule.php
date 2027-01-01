<?php

declare(strict_types=1);

namespace App\SiteAudit;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Cache\FileCache;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\View\ViewFactory;
use App\Settings\Contract\SettingsInterface;
use App\Shared\Text\ParisDate;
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
use App\SiteAudit\Controller\Site\AuditLeadController;
use App\SiteAudit\Controller\Site\AuditPageController;
use App\SiteAudit\Controller\Site\AuditPdfController;
use App\SiteAudit\Controller\Site\AuditRunController;
use App\SiteAudit\Http\UrlNormalizer;
use App\SiteAudit\Service\AuditPageData;
use App\SiteAudit\Service\AuditPdf;
use App\SiteAudit\Service\PageProbe;
use App\SiteAudit\Service\ReportCache;
use App\SiteAudit\Service\SiteAuditor;

/**
 * Enregistre les 24 critères d'audit, leurs services et les routes publiques du module SiteAudit.
 */
final class SiteAuditModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->tag(
            AuditCheckInterface::class,
            ResponseTimeCheck::class,
            CompressionCheck::class,
            PageWeightCheck::class,
            BrowserCacheCheck::class,
            AssetsCheck::class,
            TitleCheck::class,
            DescriptionCheck::class,
            HeadingsCheck::class,
            CanonicalLangCheck::class,
            StructuredDataCheck::class,
            SitemapCheck::class,
            HttpsCheck::class,
            SecurityHeadersCheck::class,
            ServerVersionCheck::class,
            LegalPagesCheck::class,
            ViewportCheck::class,
            ImageAltCheck::class,
            LayoutStabilityCheck::class,
            LandmarksCheck::class,
            FaviconCheck::class,
            ContactCtaCheck::class,
            DirectContactCheck::class,
            AfterHoursCheck::class,
            AiReadabilityCheck::class,
        );

        $container->factory(SiteAuditor::class, static fn (Container $c): SiteAuditor => self::createAuditor($c));
        $container->factory(AuditPageData::class, static fn (Container $c): AuditPageData => self::createPageData($c));
        $container->factory(AuditPdf::class, static fn (Container $c): AuditPdf => self::createPdf($c));
        $container->factory(ReportCache::class, static fn (Container $c): ReportCache => self::createReportCache($c));
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_audit', ['GET', 'HEAD'], '/audit-gratuit', [AuditPageController::class, 'show']);
        $routes->add('site_audit_run', ['POST'], '/audit-run', [AuditRunController::class, 'run']);
        $routes->add('site_audit_lead', ['POST'], '/audit-lead', [AuditLeadController::class, 'submit']);
        $routes->add('site_audit_pdf', ['POST'], '/audit-pdf', [AuditPdfController::class, 'download']);
    }

    private static function createAuditor(Container $c): SiteAuditor
    {
        /** @var list<AuditCheckInterface> $checks */
        $checks = $c->tagged(AuditCheckInterface::class);

        return new SiteAuditor(
            $c->get(UrlNormalizer::class),
            $c->get(PageProbe::class),
            $c->get(ReportCache::class),
            $c->get(ContentReaderInterface::class),
            $checks,
        );
    }

    private static function createPageData(Container $c): AuditPageData
    {
        /** @var list<AuditCheckInterface> $checks */
        $checks = $c->tagged(AuditCheckInterface::class);

        return new AuditPageData(
            $c->get(ContentReaderInterface::class),
            $c->get(TokenReplacerInterface::class),
            $c->get(Config::class),
            $checks,
        );
    }

    private static function createPdf(Container $c): AuditPdf
    {
        /** @var Config $config */
        $config = $c->get(Config::class);
        $paths = $config->array('paths');
        $root = dirname(__DIR__, 2);
        $templatesDir = $root . '/' . ltrim((string) ($paths['templates'] ?? 'templates'), '/\\');
        $cacheDir = $root . '/' . ltrim((string) ($paths['cache'] ?? 'var/cache'), '/\\') . '/dompdf';

        return new AuditPdf(
            $c->get(ViewFactory::class),
            $c->get(ContentReaderInterface::class),
            $c->get(SettingsInterface::class),
            $c->get(ParisDate::class),
            $templatesDir,
            $cacheDir,
        );
    }

    private static function createReportCache(Container $c): ReportCache
    {
        /** @var Config $config */
        $config = $c->get(Config::class);
        $paths = $config->array('paths');
        $cacheDir = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['cache'] ?? 'var/cache'), '/\\') . '/audit';

        return new ReportCache(new FileCache($cacheDir));
    }
}
