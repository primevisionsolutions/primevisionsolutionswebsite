<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Account\Contract\CurrentAccountInterface;
use App\ClientLogo\Contract\ClientLogoStatsInterface;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewHelperInterface;
use App\Dashboard\Controller\Admin\HomeController;
use App\Dashboard\Service\SiteHealth;
use App\Dashboard\View\AdminViewHelper;
use App\Settings\Contract\SettingsInterface;
use App\Team\Contract\TeamMemberProviderInterface;

/**
 * Enregistre la navigation, la vue d'accueil, les contrôles d'état et les fonctions de vue du dashboard.
 */
final class DashboardModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(SiteHealth::class, static fn (Container $c): SiteHealth => self::createSiteHealth($c));
        $container->tag(ViewHelperInterface::class, AdminViewHelper::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_home', ['GET'], '/admin', [HomeController::class, 'index'], AccountRole::Editor);
    }

    private static function createSiteHealth(Container $c): SiteHealth
    {
        /** @var Config $config */
        $config = $c->get(Config::class);
        $turnstile = $config->array('turnstile');
        $configured = trim((string) ($turnstile['site_key'] ?? '')) !== ''
            && trim((string) ($turnstile['secret'] ?? '')) !== '';

        /** @var SettingsInterface $settings */
        $settings = $c->get(SettingsInterface::class);
        /** @var CurrentAccountInterface $currentAccount */
        $currentAccount = $c->get(CurrentAccountInterface::class);
        /** @var TeamMemberProviderInterface $teamMembers */
        $teamMembers = $c->get(TeamMemberProviderInterface::class);
        /** @var ClientLogoStatsInterface $clientLogos */
        $clientLogos = $c->get(ClientLogoStatsInterface::class);

        return new SiteHealth($settings, $currentAccount, $teamMembers, $clientLogos, $configured);
    }
}
