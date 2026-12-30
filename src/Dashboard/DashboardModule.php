<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Account\Security\CurrentAccount;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\View\ViewHelperInterface;
use App\Dashboard\Controller\Admin\HomeController;
use App\Dashboard\Service\AdminMenu;
use Closure;

/**
 * Enregistre la navigation, les traductions de vue et la route d'accueil du dashboard.
 */
final class DashboardModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(ViewHelperInterface::class . '.admin', static function (Container $c): ViewHelperInterface {
            /** @var AdminMenu $adminMenu */
            $adminMenu = $c->get(AdminMenu::class);
            /** @var CurrentAccount $currentAccount */
            $currentAccount = $c->get(CurrentAccount::class);
            /** @var Config $config */
            $config = $c->get(Config::class);
            $translationsPath = dirname(__DIR__, 2) . '/' . ltrim((string) ($config->array('paths')['translations'] ?? 'translations'), '/\\') . '/admin.fr.php';
            /** @var array<string, string> $messages */
            $messages = is_file($translationsPath) ? (array) require $translationsPath : [];

            return new class ($messages, $adminMenu, $currentAccount) implements ViewHelperInterface {
                /**
                 * @param array<string, string> $messages
                 */
                public function __construct(
                    private readonly array $messages,
                    private readonly AdminMenu $adminMenu,
                    private readonly CurrentAccount $currentAccount,
                ) {
                }

                /**
                 * @return array<string, Closure>
                 */
                public function functions(): array
                {
                    return [
                        't' => function (string $key, array $params = []): string {
                            $text = $this->messages[$key] ?? $key;
                            foreach ($params as $name => $value) {
                                $text = str_replace('{' . $name . '}', (string) $value, $text);
                            }

                            return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        },
                        'admin_menu' => function (string $activeRoute = '', array $badges = []): array {
                            $account = $this->currentAccount->account();
                            if ($account === null) {
                                return [];
                            }

                            return $this->adminMenu->groupsFor($account->role, $activeRoute, $badges);
                        },
                        'admin_account' => fn (): ?object => $this->currentAccount->account(),
                    ];
                }
            };
        });

        $container->tag(ViewHelperInterface::class, ViewHelperInterface::class . '.admin');
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_home', ['GET'], '/admin', [HomeController::class, 'index'], AccountRole::Editor);
    }
}
