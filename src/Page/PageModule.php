<?php

declare(strict_types=1);

namespace App\Page;

use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Core\Container;
use App\Core\Error\ErrorPageInterface;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewHelperInterface;
use App\Page\Controller\Admin\CustomPageController;
use App\Page\Controller\Site\AboutController;
use App\Page\Controller\Site\CustomPageController as SiteCustomPageController;
use App\Page\Controller\Site\HomeController;
use App\Page\Controller\Site\LegalController;
use App\Page\Controller\Site\PricingController;
use App\Page\Controller\Site\ServiceController;
use App\Page\Controller\Site\ServicesController;
use App\Page\Service\CustomPageKnowledgeSource;
use App\Page\Service\PageSitemapProvider;
use App\Page\Service\ReservedPageSlugs;
use App\Page\Service\SiteErrorPage;
use App\Page\View\SiteViewHelper;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Enregistre la gestion des pages principales et ajoutées dans le dashboard.
 */
final class PageModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->tag(KnowledgeSourceInterface::class, CustomPageKnowledgeSource::class);
        $container->factory(
            ReservedPageSlugs::class,
            static fn (Container $c): ReservedPageSlugs => new ReservedPageSlugs($c->get(RouteCollector::class)),
        );
        $container->bind(ErrorPageInterface::class, SiteErrorPage::class);
        $container->tag(ViewHelperInterface::class, SiteViewHelper::class);
        $container->tag(SitemapProviderInterface::class, PageSitemapProvider::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_home', ['GET', 'HEAD'], '/', [HomeController::class, 'index']);
        $routes->add('site_services', ['GET', 'HEAD'], '/services', [ServicesController::class, 'index']);
        $routes->add('site_service_web', ['GET', 'HEAD'], '/creation-site-web', [ServiceController::class, 'show']);
        $routes->add('site_service_shop', ['GET', 'HEAD'], '/creation-boutique-en-ligne', [ServiceController::class, 'show']);
        $routes->add('site_service_app', ['GET', 'HEAD'], '/application-sur-mesure', [ServiceController::class, 'show']);
        $routes->add('site_service_mobile', ['GET', 'HEAD'], '/developpement-application-mobile-ios-android', [ServiceController::class, 'show']);
        $routes->add('site_service_ux', ['GET', 'HEAD'], '/design-ui-ux', [ServiceController::class, 'show']);
        $routes->add('site_service_ai', ['GET', 'HEAD'], '/chatbot-ia-et-automatisation', [ServiceController::class, 'show']);
        $routes->add('site_service_data', ['GET', 'HEAD'], '/analyse-ingenierie-donnees-data-science', [ServiceController::class, 'show']);
        $routes->add('site_service_maint', ['GET', 'HEAD'], '/maintenance-site-web', [ServiceController::class, 'show']);
        $routes->add('site_pricing', ['GET', 'HEAD'], '/tarifs', [PricingController::class, 'index']);
        $routes->add('site_about', ['GET', 'HEAD'], '/about', [AboutController::class, 'index']);
        $routes->add('site_legal', ['GET', 'HEAD'], '/mentions-legales', [LegalController::class, 'legal']);
        $routes->add('site_privacy', ['GET', 'HEAD'], '/confidentialite', [LegalController::class, 'privacy']);
        // En dernier : toute autre adresse d'un seul mot peut être une page ajoutée.
        $routes->add('site_custom_page', ['GET', 'HEAD'], '/{slug}', [SiteCustomPageController::class, 'show'], priority: -100);
        $routes->add('admin_pages_index', ['GET'], '/admin/pages', [CustomPageController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_pages_new', ['GET'], '/admin/pages/nouveau', [CustomPageController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_pages_create', ['POST'], '/admin/pages/nouveau', [CustomPageController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_pages_edit', ['GET'], '/admin/pages/{id:\d+}', [CustomPageController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_pages_update', ['POST'], '/admin/pages/{id:\d+}', [CustomPageController::class, 'update'], AccountRole::Editor);
    }
}
