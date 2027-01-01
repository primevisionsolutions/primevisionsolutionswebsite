<?php

declare(strict_types=1);

namespace App\Lead;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\Log\Logger;
use App\Core\Mail\MailerInterface;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Contract\LeadStatsInterface;
use App\Lead\Controller\Admin\LeadController;
use App\Lead\Controller\Site\ContactController;
use App\Lead\Controller\Site\PageLeadController;
use App\Lead\Repository\LeadStatsRepository;
use App\Lead\Service\LeadMailer;
use App\Lead\Service\LeadRecorder;
use App\Lead\Service\LeadSitemapProvider;
use App\Seo\Contract\SitemapProviderInterface;
use App\Settings\Contract\SettingsInterface;
use App\Shared\Text\AdminTranslations;

/**
 * Enregistre les services, contrats et routes d'administration du module Lead.
 */
final class LeadModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(LeadRecorderInterface::class, LeadRecorder::class);
        $container->bind(LeadStatsInterface::class, LeadStatsRepository::class);
        $container->factory(LeadMailer::class, static fn (Container $c): LeadMailer => self::createMailer($c));
        $container->tag(SitemapProviderInterface::class, LeadSitemapProvider::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_leads_index', ['GET'], '/admin/demandes', [LeadController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_leads_export', ['GET'], '/admin/demandes/export', [LeadController::class, 'export'], AccountRole::Editor, 10);
        $routes->add('admin_leads_show', ['GET'], '/admin/demandes/{id:\d+}', [LeadController::class, 'show'], AccountRole::Editor);
        $routes->add('admin_leads_update', ['POST'], '/admin/demandes/{id:\d+}', [LeadController::class, 'update'], AccountRole::Editor);
        $routes->add('site_contact', ['GET', 'HEAD'], '/contact', [ContactController::class, 'show']);
        $routes->add('site_contact_submit', ['POST'], '/contact', [ContactController::class, 'submit']);
        $routes->add('site_page_lead', ['POST'], '/demande', [PageLeadController::class, 'submit']);
    }

    private static function createMailer(Container $c): LeadMailer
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
        /** @var AdminTranslations $translations */
        $translations = $c->get(AdminTranslations::class);

        return new LeadMailer($mailer, $content, $settings, $views, $logger, $translations, $templatesDir);
    }
}
