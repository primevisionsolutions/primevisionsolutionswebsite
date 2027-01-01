<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\Log\Logger;
use App\Core\Mail\MailerInterface;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Newsletter\Contract\SubscriberStatsInterface;
use App\Newsletter\Controller\Admin\SubscriberController;
use App\Newsletter\Controller\Site\SubscribeController;
use App\Newsletter\Controller\Site\SubscriptionLinkController;
use App\Newsletter\Repository\NewsletterSubscriberRepository;
use App\Newsletter\Service\NewsletterMailer;

/**
 * Enregistre les services, contrats et routes du module Newsletter.
 */
final class NewsletterModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(SubscriberStatsInterface::class, NewsletterSubscriberRepository::class);
        $container->factory(NewsletterMailer::class, static fn (Container $c): NewsletterMailer => self::createMailer($c));
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_newsletter_index', ['GET'], '/admin/newsletter', [SubscriberController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_newsletter_export', ['GET'], '/admin/newsletter/export', [SubscriberController::class, 'export'], AccountRole::Editor, 10);
        $routes->add('admin_newsletter_edit', ['GET'], '/admin/newsletter/{id:\d+}', [SubscriberController::class, 'showEdit'], AccountRole::Editor);
        $routes->add('admin_newsletter_update', ['POST'], '/admin/newsletter/{id:\d+}', [SubscriberController::class, 'update'], AccountRole::Editor);
        $routes->add('site_newsletter_subscribe', ['POST'], '/newsletter', [SubscribeController::class, 'subscribe']);
        $routes->add('site_newsletter', ['GET', 'HEAD'], '/newsletter', [SubscriptionLinkController::class, 'show']);
        $routes->add('site_newsletter_confirm', ['POST'], '/newsletter/confirmation', [SubscriptionLinkController::class, 'confirm']);
        $routes->add('site_newsletter_unsubscribe', ['POST'], '/newsletter/desinscription', [SubscriptionLinkController::class, 'unsubscribe']);
    }

    private static function createMailer(Container $c): NewsletterMailer
    {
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
    }
}
