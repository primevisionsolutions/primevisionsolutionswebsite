<?php

declare(strict_types=1);

namespace App\Estimate;

use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Estimate\Controller\Site\EstimateLeadController;
use App\Estimate\Controller\Site\EstimatePageController;
use App\Estimate\Controller\Site\EstimatePdfController;

/**
 * Déclare les routes publiques du simulateur de budget (/simulateur, demande de devis et PDF).
 */
final class EstimateModule implements ModuleInterface
{
    public function register(Container $container): void
    {
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_estimate', ['GET', 'HEAD'], '/simulateur', [EstimatePageController::class, 'show']);
        $routes->add('site_estimate_lead', ['POST'], '/simulateur-lead', [EstimateLeadController::class, 'submit']);
        $routes->add('site_estimate_pdf', ['POST'], '/simulateur-pdf', [EstimatePdfController::class, 'download']);
    }
}
