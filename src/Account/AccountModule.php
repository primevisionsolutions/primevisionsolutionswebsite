<?php

declare(strict_types=1);

namespace App\Account;

use App\Account\Command\CreateAccountCommand;
use App\Account\Contract\CurrentAccountInterface;
use App\Account\Controller\Admin\AccountController;
use App\Account\Controller\Admin\LoginController;
use App\Account\Controller\Admin\SecurityController;
use App\Account\Security\Authenticator;
use App\Account\Security\CurrentAccount;
use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Shared\Security\HumanVerifierInterface;
use App\Shared\Security\SecretCipher;

/**
 * Enregistre les services, la commande CLI et les routes de connexion et gestion des comptes.
 */
final class AccountModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->bind(CurrentAccountInterface::class, CurrentAccount::class);

        $container->factory(SecretCipher::class, static function (Container $c): SecretCipher {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $keys = $config->array('keys');

            return new SecretCipher((string) ($keys['totp_encryption'] ?? ''), 'TOTP_ENCRYPTION_KEY');
        });

        $container->factory(LoginController::class, static function (Container $c): LoginController {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $turnstile = $config->array('turnstile');

            /** @var Authenticator $authenticator */
            $authenticator = $c->get(Authenticator::class);
            /** @var CurrentAccount $currentAccount */
            $currentAccount = $c->get(CurrentAccount::class);
            /** @var HumanVerifierInterface $humanVerifier */
            $humanVerifier = $c->get(HumanVerifierInterface::class);
            /** @var ViewFactory $views */
            $views = $c->get(ViewFactory::class);
            /** @var Session $session */
            $session = $c->get(Session::class);

            return new LoginController(
                authenticator: $authenticator,
                currentAccount: $currentAccount,
                humanVerifier: $humanVerifier,
                views: $views,
                session: $session,
                turnstileSiteKey: (string) ($turnstile['site_key'] ?? ''),
            );
        });

        $container->tag(CommandInterface::class, CreateAccountCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_login', ['GET'], '/admin/connexion', [LoginController::class, 'showLogin']);
        $routes->add('admin_login_submit', ['POST'], '/admin/connexion', [LoginController::class, 'submitLogin']);
        $routes->add('admin_login_code', ['GET'], '/admin/connexion/code', [LoginController::class, 'showCode']);
        $routes->add('admin_login_code_submit', ['POST'], '/admin/connexion/code', [LoginController::class, 'submitCode']);
        $routes->add('admin_logout', ['POST'], '/admin/deconnexion', [LoginController::class, 'logout'], AccountRole::Editor);

        $routes->add('admin_accounts_index', ['GET'], '/admin/comptes', [AccountController::class, 'index'], AccountRole::Admin);
        $routes->add('admin_accounts_new', ['GET'], '/admin/comptes/nouveau', [AccountController::class, 'showNew'], AccountRole::Admin);
        $routes->add('admin_accounts_create', ['POST'], '/admin/comptes/nouveau', [AccountController::class, 'create'], AccountRole::Admin);
        $routes->add('admin_accounts_edit', ['GET'], '/admin/comptes/{id:\d+}', [AccountController::class, 'showEdit'], AccountRole::Admin);
        $routes->add('admin_accounts_update', ['POST'], '/admin/comptes/{id:\d+}', [AccountController::class, 'update'], AccountRole::Admin);

        $routes->add('admin_security', ['GET'], '/admin/securite', [SecurityController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_security_password', ['POST'], '/admin/securite/mot-de-passe', [SecurityController::class, 'changePassword'], AccountRole::Editor);
        $routes->add('admin_security_totp_enable', ['POST'], '/admin/securite/2fa/activer', [SecurityController::class, 'enableTotp'], AccountRole::Editor);
        $routes->add('admin_security_totp_disable', ['POST'], '/admin/securite/2fa/desactiver', [SecurityController::class, 'disableTotp'], AccountRole::Editor);
        $routes->add('admin_security_totp_cancel', ['POST'], '/admin/securite/2fa/annuler', [SecurityController::class, 'cancelTotpSetup'], AccountRole::Editor);
        $routes->add('admin_security_totp_reset', ['POST'], '/admin/securite/2fa/reinitialiser/{id:\d+}', [SecurityController::class, 'resetColleagueTotp'], AccountRole::Admin);
    }
}
