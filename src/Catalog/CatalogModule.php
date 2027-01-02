<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Catalog\Command\SeedCatalogCommand;
use App\Catalog\Contract\PlanDirectoryInterface;
use App\Catalog\Contract\PriceProviderInterface;
use App\Catalog\Contract\ServicePageInterface;
use App\Catalog\Controller\Admin\CatalogController;
use App\Catalog\Service\CatalogEnglishImporter;
use App\Catalog\Service\PlanDirectory;
use App\Catalog\Service\PlanKnowledgeSource;
use App\Catalog\Service\PriceProvider;
use App\Catalog\Service\ServicePages;
use App\Catalog\View\PriceHelper;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewHelperInterface;
use App\Localization\Contract\EnglishDataImporterInterface;

/**
 * Enregistre le fournisseur de prix, l'administration des services et tarifs, et le peuplement du catalogue.
 */
final class CatalogModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->tag(KnowledgeSourceInterface::class, PlanKnowledgeSource::class);
        $container->bind(PriceProviderInterface::class, PriceProvider::class);
        $container->bind(ServicePageInterface::class, ServicePages::class);
        $container->bind(PlanDirectoryInterface::class, PlanDirectory::class);
        $container->tag(ViewHelperInterface::class, PriceHelper::class);
        $container->tag(CommandInterface::class, SeedCatalogCommand::class);
        $container->tag(EnglishDataImporterInterface::class, CatalogEnglishImporter::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_catalog_index', ['GET'], '/admin/services', [CatalogController::class, 'index'], AccountRole::Admin);
        $routes->add('admin_catalog_edit', ['GET'], '/admin/services/{code:[a-z0-9-]+}', [CatalogController::class, 'edit'], AccountRole::Admin);
        $routes->add('admin_catalog_update', ['POST'], '/admin/services/{code:[a-z0-9-]+}', [CatalogController::class, 'update'], AccountRole::Admin);
    }
}
