<?php

declare(strict_types=1);

namespace App\Career;

use App\Career\Command\ImportJobOffersCommand;
use App\Career\Command\SeedJobOffersCommand;
use App\Career\Contract\ApplicationStatsInterface;
use App\Career\Contract\CvStorageInterface;
use App\Career\Contract\JobOfferStatsInterface;
use App\Career\Controller\Admin\JobApplicationController;
use App\Career\Controller\Admin\JobOfferController as AdminJobOfferController;
use App\Career\Controller\Site\JobOfferController;
use App\Career\Controller\Site\JobOfferListController;
use App\Career\Repository\JobApplicationRepository;
use App\Career\Repository\JobOfferStatsRepository;
use App\Career\Service\ApplicationMailer;
use App\Career\Service\CareerSitemapProvider;
use App\Career\Service\CvStorage;
use App\Career\Service\JobOfferEnglishSkillsImporter;
use App\Career\Service\JobOfferKnowledgeSource;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\Log\Logger;
use App\Core\Mail\MailerInterface;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Localization\Contract\EnglishDataImporterInterface;
use App\Seo\Contract\SitemapProviderInterface;
use App\Settings\Contract\SettingsInterface;

/**
 * Enregistre les services, contrats et routes d'administration du module Career.
 */
final class CareerModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->tag(KnowledgeSourceInterface::class, JobOfferKnowledgeSource::class);
        $container->bind(ApplicationStatsInterface::class, JobApplicationRepository::class);
        $container->bind(JobOfferStatsInterface::class, JobOfferStatsRepository::class);
        $container->factory(CvStorageInterface::class, static fn (Container $c): CvStorageInterface => self::createCvStorage($c));
        $container->factory(ApplicationMailer::class, static fn (Container $c): ApplicationMailer => self::createApplicationMailer($c));
        $container->tag(CommandInterface::class, SeedJobOffersCommand::class, ImportJobOffersCommand::class);
        $container->tag(EnglishDataImporterInterface::class, JobOfferEnglishSkillsImporter::class);
        $container->tag(SitemapProviderInterface::class, CareerSitemapProvider::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('site_careers_index', ['GET', 'HEAD'], '/carrieres', [JobOfferListController::class, 'index']);
        $routes->add('site_careers_show', ['GET', 'HEAD'], '/carrieres/{slug}', [JobOfferController::class, 'show']);
        $routes->add('site_careers_apply', ['POST'], '/carrieres/{slug}', [JobOfferController::class, 'apply']);
        $routes->add('admin_applications_index', ['GET'], '/admin/candidatures', [JobApplicationController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_applications_export', ['GET'], '/admin/candidatures/export', [JobApplicationController::class, 'export'], AccountRole::Editor, 10);
        $routes->add('admin_applications_show', ['GET'], '/admin/candidatures/{id:\d+}', [JobApplicationController::class, 'show'], AccountRole::Editor);
        $routes->add('admin_applications_update', ['POST'], '/admin/candidatures/{id:\d+}', [JobApplicationController::class, 'update'], AccountRole::Editor);
        $routes->add('admin_applications_cv', ['GET'], '/admin/candidatures/{id:\d+}/cv', [JobApplicationController::class, 'downloadCv'], AccountRole::Editor);
        $routes->add('admin_jobs_index', ['GET'], '/admin/offres', [AdminJobOfferController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_jobs_new', ['GET'], '/admin/offres/nouveau', [AdminJobOfferController::class, 'createForm'], AccountRole::Editor);
        $routes->add('admin_jobs_create', ['POST'], '/admin/offres/nouveau', [AdminJobOfferController::class, 'store'], AccountRole::Editor);
        $routes->add('admin_jobs_edit', ['GET'], '/admin/offres/{id:\d+}', [AdminJobOfferController::class, 'editForm'], AccountRole::Editor);
        $routes->add('admin_jobs_update', ['POST'], '/admin/offres/{id:\d+}', [AdminJobOfferController::class, 'update'], AccountRole::Editor);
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

    private static function createApplicationMailer(Container $c): ApplicationMailer
    {
        /** @var Config $config */
        $config = $c->get(Config::class);
        $paths = $config->array('paths');
        $templatesDir = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['templates'] ?? 'templates'), '/\\');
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

        return new ApplicationMailer($mailer, $content, $settings, $views, $config, $logger, $templatesDir);
    }
}
