<?php

declare(strict_types=1);

namespace App\Career;

use App\Career\Command\SeedJobOffersCommand;
use App\Career\Contract\ApplicationStatsInterface;
use App\Career\Contract\CvStorageInterface;
use App\Career\Contract\JobOfferStatsInterface;
use App\Career\Controller\Admin\JobApplicationController;
use App\Career\Controller\Admin\JobOfferController;
use App\Career\Controller\Site\JobOfferListController;
use App\Career\Repository\JobApplicationRepository;
use App\Career\Repository\JobOfferStatsRepository;
use App\Career\Service\CvStorage;
use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\Log\Logger;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;

/**
 * Enregistre les services, contrats et routes d'administration du module Career.
 */
final class CareerModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(ApplicationStatsInterface::class, JobApplicationRepository::class);
        $container->bind(JobOfferStatsInterface::class, JobOfferStatsRepository::class);
        $container->factory(CvStorageInterface::class, static fn (Container $c): CvStorageInterface => self::createCvStorage($c));
        $container->tag(CommandInterface::class, SeedJobOffersCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_careers_index', ['GET', 'HEAD'], '/carrieres', [JobOfferListController::class, 'index']);
        $routes->add('admin_applications_index', ['GET'], '/admin/candidatures', [JobApplicationController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_applications_export', ['GET'], '/admin/candidatures/export', [JobApplicationController::class, 'export'], AccountRole::Editor, 10);
        $routes->add('admin_applications_show', ['GET'], '/admin/candidatures/{id:\d+}', [JobApplicationController::class, 'show'], AccountRole::Editor);
        $routes->add('admin_applications_update', ['POST'], '/admin/candidatures/{id:\d+}', [JobApplicationController::class, 'update'], AccountRole::Editor);
        $routes->add('admin_applications_cv', ['GET'], '/admin/candidatures/{id:\d+}/cv', [JobApplicationController::class, 'downloadCv'], AccountRole::Editor);
        $routes->add('admin_jobs_index', ['GET'], '/admin/offres', [JobOfferController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_jobs_new', ['GET'], '/admin/offres/nouveau', [JobOfferController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_jobs_create', ['POST'], '/admin/offres/nouveau', [JobOfferController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_jobs_edit', ['GET'], '/admin/offres/{id:\d+}', [JobOfferController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_jobs_update', ['POST'], '/admin/offres/{id:\d+}', [JobOfferController::class, 'update'], AccountRole::Editor);
    }

    private static function createCvStorage(Container $c): CvStorageInterface
    {
        /** @var Config $config */
        $config = $c->get(Config::class);
        $paths = $config->array('paths');
        $storageDir = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['cv_storage'] ?? 'var/storage/cv'), '/\\');
        /** @var Logger $logger */
        $logger = $c->get(Logger::class);

        return new CvStorage($storageDir, $logger);
    }
}
