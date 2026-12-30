<?php

declare(strict_types=1);

namespace App\Lead;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\Log\Logger;
use App\Core\Mail\MailerInterface;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Contract\LeadStatsInterface;
use App\Lead\Controller\Admin\LeadController;
use App\Lead\Repository\LeadRepository;
use App\Lead\Repository\LeadStatsRepository;
use App\Lead\Service\LeadMailer;
use App\Lead\Service\LeadRecorder;
use App\Settings\Contract\SettingsInterface;
use App\Shared\Export\CsvExporter;

/**
 * Enregistre les services, contrats et routes d'administration du module Lead.
 */
final class LeadModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(LeadRecorderInterface::class, LeadRecorder::class);
        $container->bind(LeadStatsInterface::class, LeadStatsRepository::class);

        $container->factory(LeadMailer::class, static function (Container $c): LeadMailer {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $root = dirname(__DIR__, 2);
            $templatesDir = $root . '/' . ltrim((string) ($paths['templates'] ?? 'templates'), '/\\');
            $translationsFile = $root . '/' . ltrim((string) ($paths['translations'] ?? 'translations'), '/\\') . '/admin.fr.php';
            /** @var array<string, string> $labels */
            $labels = is_file($translationsFile) ? (array) require $translationsFile : [];

            /** @var MailerInterface $mailer */
            $mailer = $c->get(MailerInterface::class);
            /** @var ContentReaderInterface $content */
            $content = $c->get(ContentReaderInterface::class);
            /** @var SettingsInterface $settings */
            $settings = $c->get(SettingsInterface::class);
            /** @var ViewFactory $views */
            $views = $c->get(ViewFactory::class);
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new LeadMailer($mailer, $content, $settings, $views, $logger, $templatesDir, $labels);
        });

        $container->factory(LeadController::class, static function (Container $c): LeadController {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $translationsFile = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['translations'] ?? 'translations'), '/\\') . '/admin.fr.php';
            /** @var array<string, string> $labels */
            $labels = is_file($translationsFile) ? (array) require $translationsFile : [];

            /** @var LeadRepository $leadRepository */
            $leadRepository = $c->get(LeadRepository::class);
            /** @var LeadStatsRepository $leadStats */
            $leadStats = $c->get(LeadStatsRepository::class);
            /** @var CsvExporter $csvExporter */
            $csvExporter = $c->get(CsvExporter::class);
            /** @var ActivityLoggerInterface $activityLogger */
            $activityLogger = $c->get(ActivityLoggerInterface::class);
            /** @var ViewFactory $views */
            $views = $c->get(ViewFactory::class);
            /** @var Session $session */
            $session = $c->get(Session::class);

            return new LeadController($leadRepository, $leadStats, $csvExporter, $activityLogger, $views, $session, $labels);
        });
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_leads_index', ['GET'], '/admin/demandes', [LeadController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_leads_export', ['GET'], '/admin/demandes/export', [LeadController::class, 'export'], AccountRole::Editor, 10);
        $routes->add('admin_leads_show', ['GET'], '/admin/demandes/{id:\d+}', [LeadController::class, 'show'], AccountRole::Editor);
        $routes->add('admin_leads_update', ['POST'], '/admin/demandes/{id:\d+}', [LeadController::class, 'update'], AccountRole::Editor);
    }
}
