<?php

declare(strict_types=1);

namespace App\Seo;

use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Routing\UrlGenerator;
use App\Core\View\ViewHelperInterface;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Contract\PageSchemasInterface;
use App\Seo\Contract\RedirectRecorderInterface;
use App\Seo\Contract\SitemapProviderInterface;
use App\Seo\Controller\Site\RobotsController;
use App\Seo\Controller\Site\SecurityTxtController;
use App\Seo\Controller\Site\SitemapController;
use App\Seo\Service\CanonicalUrl;
use App\Seo\Service\HreflangBuilder;
use App\Seo\Service\RedirectRecorder;
use App\Seo\StructuredData\ContentSchemas;
use App\Seo\StructuredData\PageSchemas;
use App\Seo\View\SeoHelper;

/**
 * Enregistre les redirections, les données structurées, le plan du site et les fichiers pour les robots.
 */
final class SeoModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(RedirectRecorderInterface::class, RedirectRecorder::class);
        $container->bind(PageSchemasInterface::class, PageSchemas::class);
        $container->bind(ContentSchemasInterface::class, ContentSchemas::class);
        $container->tag(ViewHelperInterface::class, SeoHelper::class);
        $container->factory(SitemapController::class, static fn (Container $c): SitemapController => self::createSitemapController($c));
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_sitemap', ['GET', 'HEAD'], '/sitemap.xml', [SitemapController::class, 'show']);
        $routes->add('site_robots', ['GET', 'HEAD'], '/robots.txt', [RobotsController::class, 'show']);
        $routes->add('site_security_txt', ['GET', 'HEAD'], '/.well-known/security.txt', [SecurityTxtController::class, 'show']);
    }

    private static function createSitemapController(Container $c): SitemapController
    {
        /** @var list<SitemapProviderInterface> $providers */
        $providers = $c->tagged(SitemapProviderInterface::class);

        return new SitemapController(
            $providers,
            $c->get(UrlGenerator::class),
            $c->get(CanonicalUrl::class),
            $c->get(HreflangBuilder::class),
        );
    }
}
