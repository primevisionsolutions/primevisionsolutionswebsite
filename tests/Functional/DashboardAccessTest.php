<?php

declare(strict_types=1);

namespace App\Tests\Functional;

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
        $editor = $this->createAccount('editor');
        $this->login($editor['email'], $editor['password']);

        $securityPage = $this->server->request('GET', '/admin/securite');
        self::assertSame(200, $securityPage['status']);
        $csrf = $this->server->extractCsrfToken($securityPage['body'], 'admin_security_password');
        self::assertNotSame('', $csrf);

        $checked = 0;
        foreach ($this->adminRoutes() as $route) {
            if ($route->role !== AccountRole::Admin) {
                continue;
            }
            $path = $this->concretePath($route->path);
            if (in_array('GET', $route->methods, true)) {
                $res = $this->server->request('GET', $path);
                self::assertSame(403, $res['status'], "GET $path doit renvoyer 403 à un éditeur.");
                $checked++;
            }
            if (in_array('POST', $route->methods, true)) {
                $res = $this->server->request('POST', $path, ['_form' => 'admin_security_password', '_token' => $csrf]);
                self::assertSame(403, $res['status'], "POST $path doit renvoyer 403 à un éditeur.");
                $checked++;
            }
        }
        self::assertGreaterThan(5, $checked, 'Aucune route Admin testée pour le rôle éditeur.');
    }

    public function testLastActiveAdminCannotBeDisabledDemotedOrDeleted(): void
    {
        $otherAdmins = $this->db->fetchAll("SELECT id FROM account WHERE role = 'admin' AND is_active = 1");
        foreach ($otherAdmins as $row) {
            $id = (int) $row['id'];
            $this->db->execute('UPDATE account SET is_active = 0 WHERE id = :id', ['id' => $id]);
            $this->temporarilyDisabledAdmins[] = $id;
        }

        $admin = $this->createAccount('admin');
        $this->login($admin['email'], $admin['password']);

        $editPage = $this->server->request('GET', '/admin/comptes/' . $admin['id']);
        self::assertSame(200, $editPage['status']);
        $csrf = $this->server->extractCsrfToken($editPage['body'], 'admin_accounts_update');
        self::assertNotSame('', $csrf);

        // 1. Désactivation refusée
        $this->server->request('POST', '/admin/comptes/' . $admin['id'], [
            '_form' => 'admin_accounts_update',
            '_token' => $csrf,
            'action' => 'toggle_active',
        ]);
        $row = $this->db->fetchOne('SELECT role, is_active FROM account WHERE id = :id', ['id' => $admin['id']]);
        self::assertSame('admin', $row['role'] ?? null);
        self::assertSame(1, (int) ($row['is_active'] ?? 0));

        // 2. Rétrogradation en éditeur refusée
        $this->server->request('POST', '/admin/comptes/' . $admin['id'], [
            '_form' => 'admin_accounts_update',
            '_token' => $csrf,
            'action' => 'save',
            'display_name' => 'Dernier Admin',
            'email' => $admin['email'],
            'role' => 'editor',
        ]);
        $row = $this->db->fetchOne('SELECT role, is_active FROM account WHERE id = :id', ['id' => $admin['id']]);
        self::assertSame('admin', $row['role'] ?? null);
        self::assertSame(1, (int) ($row['is_active'] ?? 0));

        // 3. Suppression refusée
        $this->server->request('POST', '/admin/comptes/' . $admin['id'], [
            '_form' => 'admin_accounts_update',
            '_token' => $csrf,
            'action' => 'delete',
        ]);
        $row = $this->db->fetchOne('SELECT role, is_active FROM account WHERE id = :id', ['id' => $admin['id']]);
        self::assertNotNull($row, 'Le dernier administrateur ne doit jamais être supprimé.');
        self::assertSame('admin', $row['role']);
        self::assertSame(1, (int) $row['is_active']);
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
