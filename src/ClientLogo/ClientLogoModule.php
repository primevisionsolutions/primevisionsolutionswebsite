<?php

declare(strict_types=1);

namespace App\ClientLogo;

use App\ClientLogo\Contract\ClientLogoReaderInterface;
use App\ClientLogo\Contract\ClientLogoStatsInterface;
use App\ClientLogo\Controller\Admin\ClientLogoController;
use App\ClientLogo\Repository\ClientLogoRepository;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;

/**
 * Enregistre la gestion des logos clients et leur compteur d'affichage sur l'accueil.
 */
final class ClientLogoModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(ClientLogoStatsInterface::class, ClientLogoRepository::class);
        $container->bind(ClientLogoReaderInterface::class, ClientLogoRepository::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_client_logos_index', ['GET'], '/admin/logos', [ClientLogoController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_client_logos_new', ['GET'], '/admin/logos/nouveau', [ClientLogoController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_client_logos_create', ['POST'], '/admin/logos/nouveau', [ClientLogoController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_client_logos_edit', ['GET'], '/admin/logos/{id:\d+}', [ClientLogoController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_client_logos_update', ['POST'], '/admin/logos/{id:\d+}', [ClientLogoController::class, 'update'], AccountRole::Editor);
    }
}
