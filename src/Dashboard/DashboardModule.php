<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Account\Contract\CurrentAccountInterface;
use App\Career\Contract\ApplicationStatsInterface;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewHelperInterface;
use App\Dashboard\Controller\Admin\HomeController;
use App\Dashboard\Service\AdminMenu;
use App\Dashboard\Service\SiteHealth;
use App\Dashboard\View\AdminViewHelper;
use App\Lead\Contract\LeadStatsInterface;
use App\Settings\Contract\SettingsInterface;

/**
 * Enregistre la navigation, la vue d'accueil, les contrôles d'état et les fonctions de vue du dashboard.
 */
final class DashboardModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(SiteHealth::class, static function (Container $c): SiteHealth {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $turnstile = $config->array('turnstile');
            $configured = trim((string) ($turnstile['site_key'] ?? '')) !== ''
                && trim((string) ($turnstile['secret'] ?? '')) !== '';

            /** @var SettingsInterface $settings */
            $settings = $c->get(SettingsInterface::class);
            /** @var CurrentAccountInterface $currentAccount */
            $currentAccount = $c->get(CurrentAccountInterface::class);

            return new SiteHealth($settings, $currentAccount, $configured);
        });

        $container->factory(AdminViewHelper::class, static function (Container $c): AdminViewHelper {
            /** @var AdminMenu $adminMenu */
            $adminMenu = $c->get(AdminMenu::class);
            /** @var CurrentAccountInterface $currentAccount */
            $currentAccount = $c->get(CurrentAccountInterface::class);
            /** @var LeadStatsInterface $leadStats */
            $leadStats = $c->get(LeadStatsInterface::class);
            /** @var ApplicationStatsInterface $applicationStats */
            $applicationStats = $c->get(ApplicationStatsInterface::class);
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $relative = ltrim((string) ($paths['translations'] ?? 'translations'), '/\\');
            $translationsPath = dirname(__DIR__, 2) . '/' . $relative . '/admin.fr.php';

            return new AdminViewHelper($adminMenu, $currentAccount, $leadStats, $applicationStats, $translationsPath);
        });

        $container->tag(ViewHelperInterface::class, AdminViewHelper::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_home', ['GET'], '/admin', [HomeController::class, 'index'], AccountRole::Editor);
    }
}
