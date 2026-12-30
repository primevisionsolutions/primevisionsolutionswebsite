<?php

declare(strict_types=1);

namespace App\Settings;

use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Controller\Admin\ContactDetailsController;
use App\Settings\Controller\Admin\LinksController;
use App\Settings\Service\Settings;

/**
 * Enregistre le service de réglages ainsi que les écrans « Coordonnées » et « Liens entre pages ».
 */
final class SettingsModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(SettingsInterface::class, Settings::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_settings_contact', ['GET'], '/admin/coordonnees', [ContactDetailsController::class, 'index'], AccountRole::Admin);
        $routes->add('admin_settings_contact_save', ['POST'], '/admin/coordonnees', [ContactDetailsController::class, 'save'], AccountRole::Admin);
        $routes->add('admin_internal_links_index', ['GET'], '/admin/liens', [LinksController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_internal_links_save', ['POST'], '/admin/liens', [LinksController::class, 'save'], AccountRole::Editor);
    }
}
