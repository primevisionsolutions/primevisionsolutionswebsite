<?php

declare(strict_types=1);

namespace App\Localization;

use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\Database\Database;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Localization\Command\ImportEnglishDataCommand;
use App\Localization\Command\SeedLocalesCommand;
use App\Localization\Contract\EnglishDataImporterInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Localization\Controller\Admin\LocaleController;
use App\Localization\Service\LocaleProvider;

/**
 * Enregistre les services, la commande d'initialisation et l'administration des langues.
 */
final class LocalizationModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(LocaleProviderInterface::class, LocaleProvider::class);
        $container->factory(ImportEnglishDataCommand::class, static function (Container $c): ImportEnglishDataCommand {
            /** @var list<EnglishDataImporterInterface> $importers */
            $importers = $c->tagged(EnglishDataImporterInterface::class);

            return new ImportEnglishDataCommand($c->get(Database::class), $importers);
        });
        $container->tag(CommandInterface::class, SeedLocalesCommand::class, ImportEnglishDataCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_locales_index', ['GET'], '/admin/langues', [LocaleController::class, 'index'], AccountRole::Admin);
        $routes->add('admin_locales_new', ['GET'], '/admin/langues/nouveau', [LocaleController::class, 'createForm'], AccountRole::Admin);
        $routes->add('admin_locales_create', ['POST'], '/admin/langues/nouveau', [LocaleController::class, 'create'], AccountRole::Admin);
        $routes->add('admin_locales_edit', ['GET'], '/admin/langues/{code:[a-z][a-z]}', [LocaleController::class, 'edit'], AccountRole::Admin);
        $routes->add('admin_locales_update', ['POST'], '/admin/langues/{code:[a-z][a-z]}', [LocaleController::class, 'update'], AccountRole::Admin);
    }
}
