<?php

declare(strict_types=1);

namespace App\Portfolio;

use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Portfolio\Contract\ProjectStatsInterface;
use App\Portfolio\Controller\Admin\ProjectController;
use App\Portfolio\Repository\ProjectStatsRepository;

/**
 * Enregistre la gestion des réalisations et son compteur de projets publiés.
 */
final class PortfolioModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(ProjectStatsInterface::class, ProjectStatsRepository::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_projects_index', ['GET'], '/admin/realisations', [ProjectController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_projects_new', ['GET'], '/admin/realisations/nouveau', [ProjectController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_projects_create', ['POST'], '/admin/realisations/nouveau', [ProjectController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_projects_edit', ['GET'], '/admin/realisations/{id:\d+}', [ProjectController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_projects_update', ['POST'], '/admin/realisations/{id:\d+}', [ProjectController::class, 'update'], AccountRole::Editor);
    }
}
