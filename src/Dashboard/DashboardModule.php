<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Account\Contract\CurrentAccountInterface;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewHelperInterface;
use App\Dashboard\Controller\Admin\HomeController;
use App\Dashboard\Service\AdminMenu;
use App\Dashboard\View\AdminViewHelper;

/**
 * Enregistre la navigation, les fonctions de vue du dashboard et la route d'accueil.
 */
final class DashboardModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(AdminViewHelper::class, static function (Container $c): AdminViewHelper {
            /** @var AdminMenu $adminMenu */
            $adminMenu = $c->get(AdminMenu::class);
            /** @var CurrentAccountInterface $currentAccount */
            $currentAccount = $c->get(CurrentAccountInterface::class);
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $relative = ltrim((string) ($paths['translations'] ?? 'translations'), '/\\');
            $translationsPath = dirname(__DIR__, 2) . '/' . $relative . '/admin.fr.php';

            return new AdminViewHelper($adminMenu, $currentAccount, $translationsPath);
        });

        $container->tag(ViewHelperInterface::class, AdminViewHelper::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_home', ['GET'], '/admin', [HomeController::class, 'index'], AccountRole::Editor);
    }
}
