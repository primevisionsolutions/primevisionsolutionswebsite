<?php

declare(strict_types=1);

namespace App\Settings;

use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Service\Settings;

/**
 * Enregistre le service de lecture et d'écriture des réglages du site.
 */
final class SettingsModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(SettingsInterface::class, Settings::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
