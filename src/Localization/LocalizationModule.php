<?php

declare(strict_types=1);

namespace App\Localization;

use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Localization\Command\SeedLocalesCommand;
use App\Localization\Contract\LocaleProviderInterface;
use App\Localization\Service\LocaleProvider;

/**
 * Enregistre les services et la commande d'initialisation des langues.
 */
final class LocalizationModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(LocaleProviderInterface::class, LocaleProvider::class);
        $container->tag(CommandInterface::class, SeedLocalesCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
