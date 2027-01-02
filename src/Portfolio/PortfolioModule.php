<?php

declare(strict_types=1);

namespace App\Portfolio;

use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Localization\Contract\EnglishDataImporterInterface;
use App\Portfolio\Command\SeedProjectsCommand;
use App\Portfolio\Contract\ProjectSeoTitleSyncInterface;
use App\Portfolio\Contract\ProjectStatsInterface;
use App\Portfolio\Controller\Admin\ProjectController;
use App\Portfolio\Controller\Site\ProjectController as SiteProjectController;
use App\Portfolio\Controller\Site\ProjectListController;
use App\Portfolio\Repository\ProjectStatsRepository;
use App\Portfolio\Repository\ProjectTranslationRepository;
use App\Portfolio\Service\PortfolioSitemapProvider;
use App\Portfolio\Service\ProjectEnglishImporter;
use App\Portfolio\Service\ProjectKnowledgeSource;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Enregistre la page et la gestion des réalisations, leur compteur et leurs projets de démonstration.
 */
final class PortfolioModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->tag(KnowledgeSourceInterface::class, ProjectKnowledgeSource::class);
        $container->bind(ProjectStatsInterface::class, ProjectStatsRepository::class);
        $container->bind(ProjectSeoTitleSyncInterface::class, ProjectTranslationRepository::class);
        $container->tag(CommandInterface::class, SeedProjectsCommand::class);
        $container->tag(SitemapProviderInterface::class, PortfolioSitemapProvider::class);
        $container->tag(EnglishDataImporterInterface::class, ProjectEnglishImporter::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_projects_index', ['GET', 'HEAD'], '/realisations', [ProjectListController::class, 'index']);
        $routes->add('site_projects_show', ['GET', 'HEAD'], '/realisations/{slug}', [SiteProjectController::class, 'show']);
        $routes->add('admin_projects_index', ['GET'], '/admin/realisations', [ProjectController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_projects_new', ['GET'], '/admin/realisations/nouveau', [ProjectController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_projects_create', ['POST'], '/admin/realisations/nouveau', [ProjectController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_projects_edit', ['GET'], '/admin/realisations/{id:\d+}', [ProjectController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_projects_update', ['POST'], '/admin/realisations/{id:\d+}', [ProjectController::class, 'update'], AccountRole::Editor);
    }
}
