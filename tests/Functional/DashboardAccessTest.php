<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Account\Repository\AccountRepository;
use App\Account\Service\AccountManager;
use App\Core\Routing\Route;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;

/**
 * Vérifie la protection de toutes les routes /admin*, les droits éditeur/admin et la protection du dernier admin.
 */
final class DashboardAccessTest extends FunctionalTestCase
{
    /** @var list<string> */
    private const array PUBLIC_ADMIN_PATHS = ['/admin/connexion', '/admin/connexion/code', '/admin/deconnexion'];

    /**
     * Liste attendue des routes réservées à l'administrateur (« Régler »), indépendante des déclarations de module.
     *
     * @var list<string>
     */
    private const array EXPECTED_ADMIN_ONLY_ROUTES = [
        'admin_accounts_create',
        'admin_accounts_edit',
        'admin_accounts_index',
        'admin_accounts_new',
        'admin_accounts_update',
        'admin_catalog_edit',
        'admin_catalog_index',
        'admin_catalog_update',
        'admin_chatbot_conversation',
        'admin_chatbot_conversations',
        'admin_chatbot_index',
        'admin_chatbot_limits',
        'admin_chatbot_provider_create',
        'admin_chatbot_provider_delete',
        'admin_chatbot_provider_move',
        'admin_chatbot_provider_test',
        'admin_chatbot_provider_toggle',
        'admin_chatbot_provider_update',
        'admin_chatbot_rebuild',
        'admin_chatbot_switch',
        'admin_locales_create',
        'admin_locales_edit',
        'admin_locales_index',
        'admin_locales_new',
        'admin_locales_update',
        'admin_security_totp_reset',
        'admin_settings_contact',
        'admin_settings_contact_save',
    ];

    private HttpTestServer $server;

    /** @var list<int> */
    private array $accountIds = [];

    /** @var list<int> */
    private array $temporarilyDisabledAdmins = [];

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->clearRateLimits();
        $this->server = new HttpTestServer();
        $this->server->start();
    }

    protected function tearDown(): void
    {
        $this->server->stop();
        foreach ($this->temporarilyDisabledAdmins as $id) {
            $this->db->execute('UPDATE account SET is_active = 1 WHERE id = :id', ['id' => $id]);
        }
        $this->temporarilyDisabledAdmins = [];
        foreach ($this->accountIds as $id) {
            $this->db->execute('DELETE FROM account WHERE id = :id', ['id' => $id]);
        }
        $this->accountIds = [];
        $this->clearRateLimits();
    }

    public function testEveryAdminRouteRequiresAuthentication(): void
    {
        $loginPage = $this->server->request('GET', '/admin/connexion');
        self::assertSame(200, $loginPage['status']);
        $csrf = $this->server->extractCsrfToken($loginPage['body'], 'admin_login');
        self::assertNotSame('', $csrf);

        $checked = 0;
        foreach ($this->adminRoutes() as $route) {
            $path = $this->concretePath($route->path);
            if (in_array('GET', $route->methods, true)) {
                $res = $this->server->request('GET', $path);
                self::assertSame(302, $res['status'], "GET $path doit rediriger vers la connexion.");
                self::assertSame('/admin/connexion', $res['headers']['location'] ?? null, "GET $path");
                $checked++;
            }
            if (in_array('POST', $route->methods, true)) {
                $res = $this->server->request('POST', $path, ['_form' => 'admin_login', '_token' => $csrf]);
                self::assertSame(302, $res['status'], "POST $path doit rediriger vers la connexion.");
                self::assertSame('/admin/connexion', $res['headers']['location'] ?? null, "POST $path");
                $checked++;
            }
        }
        self::assertGreaterThan(20, $checked, 'Trop peu de routes /admin testées.');
    }

    public function testEditorIsForbiddenOnEveryAdminOnlyRoute(): void
    {
        $declared = [];
        $adminRoutes = [];
        foreach ($this->adminRoutes() as $route) {
            if ($route->role === AccountRole::Admin) {
                $declared[] = $route->name;
                $adminRoutes[] = $route;
            }
        }
        sort($declared);
        self::assertSame(
            self::EXPECTED_ADMIN_ONLY_ROUTES,
            $declared,
            'La liste des routes réservées à l’administrateur a changé.',
        );

        $editor = $this->createAccount('editor');
        $this->login($editor['email'], $editor['password']);
        $securityPage = $this->server->request('GET', '/admin/securite');
        self::assertSame(200, $securityPage['status']);
        $csrf = $this->server->extractCsrfToken($securityPage['body'], 'admin_security_password');

        foreach ($adminRoutes as $route) {
            $path = $this->concretePath($route->path);
            if (in_array('GET', $route->methods, true)) {
                $res = $this->server->request('GET', $path);
                self::assertSame(403, $res['status'], "GET $path doit renvoyer 403 à un éditeur.");
            }
            if (in_array('POST', $route->methods, true)) {
                $res = $this->server->request('POST', $path, ['_form' => 'admin_security_password', '_token' => $csrf]);
                self::assertSame(403, $res['status'], "POST $path doit renvoyer 403 à un éditeur.");
            }
        }
    }

    public function testLastActiveAdminCannotBeDisabledDemotedOrDeleted(): void
    {
        $this->disableExistingAdmins();
        $admin = $this->createAccount('admin');
        $other = $this->createAccount('editor');
        $this->login($admin['email'], $admin['password']);

        $selfPage = $this->server->request('GET', '/admin/comptes/' . $admin['id']);
        self::assertSame(200, $selfPage['status']);
        $saveToken = $this->server->extractCsrfToken($selfPage['body'], 'admin_account');

        $otherPage = $this->server->request('GET', '/admin/comptes/' . $other['id'] . '?supprimer=1');
        self::assertSame(200, $otherPage['status']);
        $toggleToken = $this->server->extractCsrfToken($otherPage['body'], 'admin_account_toggle');
        $deleteToken = $this->server->extractCsrfToken($otherPage['body'], 'admin_account_delete');

        $this->assertDemotionRefused($admin, $saveToken);
        $this->assertSelfToggleRefused($admin['id'], $toggleToken);
        $this->assertSelfDeleteRefused($admin['id'], $deleteToken);
    }

    public function testLastActiveAdminGuardWhenActorDiffersFromTarget(): void
    {
        $this->disableExistingAdmins();
        $admin = $this->createAccount('admin');
        $other = $this->createAccount('editor');

        $repo = $this->container->get(AccountRepository::class);
        $manager = $this->container->get(AccountManager::class);
        $lastAdmin = $repo->findById($admin['id']);
        self::assertNotNull($lastAdmin);

        $disable = $manager->setActive($lastAdmin, false, $other['id']);
        self::assertSame(['ok' => false, 'error' => 'account.error.last_admin'], $disable);

        $delete = $manager->delete($lastAdmin, $other['id']);
        self::assertSame(['ok' => false, 'error' => 'account.error.last_admin'], $delete);

        $row = $this->db->fetchOne('SELECT role, is_active FROM account WHERE id = :id', ['id' => $admin['id']]);
        self::assertNotNull($row);
        self::assertSame('admin', $row['role']);
        self::assertSame(1, (int) $row['is_active']);
    }

    private function disableExistingAdmins(): void
    {
        $otherAdmins = $this->db->fetchAll("SELECT id FROM account WHERE role = 'admin' AND is_active = 1");
        foreach ($otherAdmins as $row) {
            $id = (int) $row['id'];
            $this->db->execute('UPDATE account SET is_active = 0 WHERE id = :id', ['id' => $id]);
            $this->temporarilyDisabledAdmins[] = $id;
        }
    }

    /**
     * @param array{id: int, email: string, password: string} $admin
     */
    private function assertDemotionRefused(array $admin, string $saveToken): void
    {
        $res = $this->server->request('POST', '/admin/comptes/' . $admin['id'], [
            '_form' => 'admin_account',
            '_token' => $saveToken,
            'action' => 'save',
            'display_name' => 'Dernier Admin',
            'email' => $admin['email'],
            'role' => 'editor',
        ]);
        self::assertSame(422, $res['status']);
        self::assertStringContainsString(
            $this->adminTranslation('account.error.last_admin'),
            html_entity_decode($res['body'], ENT_QUOTES, 'UTF-8'),
        );
        $row = $this->db->fetchOne('SELECT role, is_active FROM account WHERE id = :id', ['id' => $admin['id']]);
        self::assertSame('admin', $row['role'] ?? null);
        self::assertSame(1, (int) ($row['is_active'] ?? 0));
    }

    private function assertSelfToggleRefused(int $adminId, string $toggleToken): void
    {
        $res = $this->server->request('POST', '/admin/comptes/' . $adminId, [
            '_form' => 'admin_account_toggle',
            '_token' => $toggleToken,
            'action' => 'toggle_active',
        ]);
        self::assertSame(302, $res['status']);
        self::assertSame('/admin/comptes/' . $adminId, $res['headers']['location'] ?? null);
        $follow = $this->server->request('GET', '/admin/comptes/' . $adminId);
        self::assertStringContainsString(
            $this->adminTranslation('account.error.cannot_disable_self'),
            html_entity_decode($follow['body'], ENT_QUOTES, 'UTF-8'),
        );
        $row = $this->db->fetchOne('SELECT is_active FROM account WHERE id = :id', ['id' => $adminId]);
        self::assertSame(1, (int) ($row['is_active'] ?? 0));
    }

    private function assertSelfDeleteRefused(int $adminId, string $deleteToken): void
    {
        $res = $this->server->request('POST', '/admin/comptes/' . $adminId, [
            '_form' => 'admin_account_delete',
            '_token' => $deleteToken,
            'action' => 'delete',
        ]);
        self::assertSame(302, $res['status']);
        self::assertSame('/admin/comptes/' . $adminId, $res['headers']['location'] ?? null);
        $follow = $this->server->request('GET', '/admin/comptes/' . $adminId);
        self::assertStringContainsString(
            $this->adminTranslation('account.error.cannot_delete_self'),
            html_entity_decode($follow['body'], ENT_QUOTES, 'UTF-8'),
        );
        $row = $this->db->fetchOne('SELECT role, is_active FROM account WHERE id = :id', ['id' => $adminId]);
        self::assertNotNull($row, 'Le dernier administrateur ne doit jamais être supprimé.');
        self::assertSame('admin', $row['role']);
        self::assertSame(1, (int) $row['is_active']);
    }

    private function adminTranslation(string $key): string
    {
        /** @var array<string, string> $messages */
        $messages = require dirname(__DIR__, 2) . '/translations/admin.fr.php';
        self::assertArrayHasKey($key, $messages);

        return $messages[$key];
    }

    /**
     * @return list<Route>
     */
    private function adminRoutes(): array
    {
        $collector = $this->container->get(RouteCollector::class);
        $routes = [];
        foreach ($collector->all() as $route) {
            if (!str_starts_with($route->path, '/admin')) {
                continue;
            }
            if (in_array($route->path, self::PUBLIC_ADMIN_PATHS, true)) {
                continue;
            }
            $routes[] = $route;
        }

        return $routes;
    }

    private function concretePath(string $pattern): string
    {
        $replaced = preg_replace_callback('/\{([a-zA-Z_]+)(?::[^}]+)?\}/', static fn (array $m): string => match ($m[1]) {
            'id' => '999999',
            'code' => 'fr',
            'page' => 'accueil',
            'section' => 'ouverture',
            'service' => 'web',
            default => 'test',
        }, $pattern);

        return is_string($replaced) ? $replaced : $pattern;
    }

    /**
     * @return array{id: int, email: string, password: string}
     */
    private function createAccount(string $role): array
    {
        $email = 'dash_' . $role . '_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $password = 'DashPass123456!';
        $this->db->execute(
            'INSERT INTO account (email, display_name, password, role, is_active, created_at, updated_at)
             VALUES (:e, :n, :h, :r, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['e' => $email, 'n' => 'Compte ' . $role, 'h' => password_hash($password, PASSWORD_DEFAULT), 'r' => $role],
        );
        $id = $this->db->lastInsertId();
        $this->accountIds[] = $id;

        return ['id' => $id, 'email' => $email, 'password' => $password];
    }

    private function login(string $email, string $password): void
    {
        $this->server->resetCookies();
        $page = $this->server->request('GET', '/admin/connexion');
        $csrf = $this->server->extractCsrfToken($page['body'], 'admin_login');
        $submit = $this->server->request('POST', '/admin/connexion', [
            '_form' => 'admin_login',
            '_token' => $csrf,
            'email' => $email,
            'password' => $password,
        ]);
        self::assertSame(302, $submit['status'], "Connexion échouée pour $email.");
    }
}
