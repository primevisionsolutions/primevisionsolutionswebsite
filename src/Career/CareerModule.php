<?php

declare(strict_types=1);

namespace App\Career;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Career\Contract\ApplicationStatsInterface;
use App\Career\Contract\CvStorageInterface;
use App\Career\Controller\Admin\JobApplicationController;
use App\Career\Repository\JobApplicationRepository;
use App\Career\Service\CvStorage;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\Log\Logger;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Shared\Export\CsvExporter;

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
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new CvStorage($storageDir, $logger);
        });

        $container->factory(JobApplicationController::class, static function (Container $c): JobApplicationController {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $translationsFile = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['translations'] ?? 'translations'), '/\\') . '/admin.fr.php';
            /** @var array<string, string> $labels */
            $labels = is_file($translationsFile) ? (array) require $translationsFile : [];

            /** @var JobApplicationRepository $repo */
            $repo = $c->get(JobApplicationRepository::class);
            /** @var CvStorageInterface $cvStorage */
            $cvStorage = $c->get(CvStorageInterface::class);
            /** @var CsvExporter $csvExporter */
            $csvExporter = $c->get(CsvExporter::class);
            /** @var CurrentAccountInterface $currentAccount */
            $currentAccount = $c->get(CurrentAccountInterface::class);
            /** @var ActivityLoggerInterface $activityLogger */
            $activityLogger = $c->get(ActivityLoggerInterface::class);
            /** @var ViewFactory $views */
            $views = $c->get(ViewFactory::class);
            /** @var Session $session */
            $session = $c->get(Session::class);

            return new JobApplicationController($repo, $cvStorage, $csvExporter, $currentAccount, $activityLogger, $views, $session, $labels);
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
