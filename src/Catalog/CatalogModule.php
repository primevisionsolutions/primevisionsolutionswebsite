<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Catalog\Command\SeedCatalogCommand;
use App\Catalog\Contract\PriceProviderInterface;
use App\Catalog\Service\PriceProvider;
use App\Catalog\View\PriceHelper;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\View\ViewHelperInterface;

/**
 * Enregistre le fournisseur de prix, les fonctions de vue et le peuplement du catalogue.
 */
final class CatalogModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(PriceProviderInterface::class, PriceProvider::class);
        $container->tag(ViewHelperInterface::class, PriceHelper::class);
        $container->tag(CommandInterface::class, SeedCatalogCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
