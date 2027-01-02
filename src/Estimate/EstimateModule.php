<?php

declare(strict_types=1);

namespace App\Estimate;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Estimate\Contract\WorkshopSourceInterface;
use App\Estimate\Controller\Site\DemoPageController;
use App\Estimate\Controller\Site\EstimateLeadController;
use App\Estimate\Controller\Site\EstimatePageController;
use App\Estimate\Controller\Site\EstimatePdfController;
use App\Estimate\Controller\Site\MobileEstimatePageController;
use App\Estimate\Controller\Site\StylePageController;
use App\Estimate\Controller\Site\WorkshopLeadController;
use App\Estimate\Form\EstimateLeadForm;
use App\Estimate\Service\DemoLeadSource;
use App\Estimate\Service\EstimateSitemapProvider;
use App\Estimate\Service\MobileLeadSource;
use App\Estimate\Service\StyleLeadSource;
use App\Estimate\Service\WorkshopLeadHandler;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare les routes publiques des simulateurs, du configurateur de style et de la démonstration IA,
 * leurs demandes de devis et le PDF.
 */
final class EstimateModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->tag(WorkshopSourceInterface::class, MobileLeadSource::class, StyleLeadSource::class, DemoLeadSource::class);
        $container->factory(WorkshopLeadHandler::class, static function (Container $c): WorkshopLeadHandler {
            $sources = [];
            foreach ($c->tagged(WorkshopSourceInterface::class) as $source) {
                if ($source instanceof WorkshopSourceInterface) {
                    $sources[] = $source;
                }
            }

            return new WorkshopLeadHandler(
                $sources,
                $c->get(EstimateLeadForm::class),
                $c->get(ContentReaderInterface::class),
                $c->get(TokenReplacerInterface::class),
            );
        });
        $container->tag(SitemapProviderInterface::class, EstimateSitemapProvider::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_estimate', ['GET', 'HEAD'], '/simulateur', [EstimatePageController::class, 'show']);
        $routes->add('site_estimate_lead', ['POST'], '/simulateur-lead', [EstimateLeadController::class, 'submit']);
        $routes->add('site_estimate_pdf', ['POST'], '/simulateur-pdf', [EstimatePdfController::class, 'download']);
        $routes->add('site_mobile_estimate', ['GET', 'HEAD'], '/simulateur-mobile', [MobileEstimatePageController::class, 'show']);
        $routes->add('site_style', ['GET', 'HEAD'], '/configurateur-style', [StylePageController::class, 'show']);
        $routes->add('site_demo', ['GET', 'HEAD'], '/demo-ia', [DemoPageController::class, 'show']);
        $routes->add('site_workshop_lead', ['POST'], '/atelier-lead', [WorkshopLeadController::class, 'submit']);
    }
}
