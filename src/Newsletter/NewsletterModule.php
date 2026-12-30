<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Account\Contract\CurrentAccountInterface;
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
use App\Newsletter\Contract\SubscriberStatsInterface;
use App\Newsletter\Controller\Admin\SubscriberController;
use App\Newsletter\Repository\NewsletterSubscriberRepository;
use App\Newsletter\Service\NewsletterMailer;
use App\Shared\Export\CsvExporter;

/**
 * Enregistre les services, contrats et routes d'administration du module Newsletter.
 */
final class NewsletterModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(SubscriberStatsInterface::class, NewsletterSubscriberRepository::class);

        $container->factory(NewsletterMailer::class, static function (Container $c): NewsletterMailer {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $templatesDir = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['templates'] ?? 'templates'), '/\\');

            /** @var MailerInterface $mailer */
            $mailer = $c->get(MailerInterface::class);
            /** @var ContentReaderInterface $content */
            $content = $c->get(ContentReaderInterface::class);
            /** @var ViewFactory $views */
            $views = $c->get(ViewFactory::class);
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new NewsletterMailer($mailer, $content, $views, $logger, $config->string('url', 'http://localhost'), $templatesDir);
        });

        $container->factory(SubscriberController::class, static function (Container $c): SubscriberController {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $translationsFile = dirname(__DIR__, 2) . '/' . ltrim((string) ($paths['translations'] ?? 'translations'), '/\\') . '/admin.fr.php';
            /** @var array<string, string> $labels */
            $labels = is_file($translationsFile) ? (array) require $translationsFile : [];

            /** @var NewsletterSubscriberRepository $repo */
            $repo = $c->get(NewsletterSubscriberRepository::class);
            /** @var NewsletterMailer $mailer */
            $mailer = $c->get(NewsletterMailer::class);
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

            return new SubscriberController($repo, $mailer, $csvExporter, $currentAccount, $activityLogger, $views, $session, $labels);
        });
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_newsletter_index', ['GET'], '/admin/newsletter', [SubscriberController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_newsletter_export', ['GET'], '/admin/newsletter/export', [SubscriberController::class, 'export'], AccountRole::Editor, 10);
        $routes->add('admin_newsletter_edit', ['GET'], '/admin/newsletter/{id:\d+}', [SubscriberController::class, 'showEdit'], AccountRole::Editor);
        $routes->add('admin_newsletter_update', ['POST'], '/admin/newsletter/{id:\d+}', [SubscriberController::class, 'update'], AccountRole::Editor);
    }
}
