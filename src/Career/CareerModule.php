<?php

declare(strict_types=1);

namespace App\Career;

use App\Career\Contract\ApplicationStatsInterface;
use App\Career\Contract\CvStorageInterface;
use App\Career\Controller\Admin\JobApplicationController;
use App\Career\Repository\JobApplicationRepository;
use App\Career\Service\CvStorage;
use App\Core\Config\Config;
use App\Core\Container;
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

        $container->factory(CvStorageInterface::class, static function (Container $c): CvStorageInterface {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $storageDir = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['cv_storage'] ?? 'var/storage/cv'), '/\\');

            return new CvStorage($storageDir);
        });
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_applications_index', ['GET'], '/admin/candidatures', [JobApplicationController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_applications_export', ['GET'], '/admin/candidatures/export', [JobApplicationController::class, 'export'], AccountRole::Editor, 10);
        $routes->add('admin_applications_show', ['GET'], '/admin/candidatures/{id:\d+}', [JobApplicationController::class, 'show'], AccountRole::Editor);
        $routes->add('admin_applications_update', ['POST'], '/admin/candidatures/{id:\d+}', [JobApplicationController::class, 'update'], AccountRole::Editor);
        $routes->add('admin_applications_cv', ['GET'], '/admin/candidatures/{id:\d+}/cv', [JobApplicationController::class, 'downloadCv'], AccountRole::Editor);
    }
}
