<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Account\Contract\CurrentAccountInterface;
use App\Account\Entity\Account;
use App\Account\Repository\AccountRepository;
use App\Core\Http\Response;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use ReflectionProperty;

/**
 * Socle partagé pour tester les contrôleurs d'administration in-process (avec nettoyage en base).
 */
abstract class AdminFunctionalTestCase extends FunctionalTestCase
{
    /** @var list<int> */
    private array $createdAccountIds = [];

    protected Account $admin;

    protected Account $editor;

    private ?Account $activeAccount = null;

    protected function setUpAdmin(): void
    {
        $this->bootKernel();
        $this->clearRateLimits();
        $this->activeAccount = null;
        $this->admin = $this->createAccount(AccountRole::Admin);
        $this->editor = $this->createAccount(AccountRole::Editor);
        $this->actAs($this->admin);
    }

    protected function tearDownAdmin(): void
    {
        foreach ($this->createdAccountIds as $id) {
            $this->db->execute('DELETE FROM activity_log WHERE account_id = :id', ['id' => $id]);
            $this->db->execute('DELETE FROM account WHERE id = :id', ['id' => $id]);
        }
        $this->createdAccountIds = [];
        $this->clearRateLimits();
    }

    protected function createAccount(AccountRole $role): Account
    {
        $email = 'adm_test_' . $role->value . '_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $this->db->execute(
            'INSERT INTO account (email, display_name, password, role, is_active, created_at, updated_at)
             VALUES (:e, :n, :h, :r, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'e' => $email,
                'n' => 'Test ' . $role->value,
                'h' => password_hash('TestAdminPass123!', PASSWORD_DEFAULT),
                'r' => $role->value,
            ],
        );
        $id = $this->db->lastInsertId();
        $this->createdAccountIds[] = $id;
        $account = $this->container->get(AccountRepository::class)->findById($id);
        self::assertNotNull($account);

        return $account;
    }

    protected function actAs(Account $account): void
    {
        $alreadyBound = $this->activeAccount !== null;
        $this->activeAccount = $account;
        if ($alreadyBound) {
            return;
        }
        $ref = &$this->activeAccount;
        $fake = new class ($ref) implements CurrentAccountInterface {
            public function __construct(private ?Account &$account)
            {
            }

            public function id(): ?int
            {
                return $this->account?->id;
            }

            public function account(): ?Account
            {
                return $this->account;
            }
        };
        $instancesProp = new ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $instancesProp->getValue($this->container);
        $instances[CurrentAccountInterface::class] = $fake;
        $instancesProp->setValue($this->container, $instances);
    }

    protected function assertUnauthenticatedRedirects(string $method, string $path): void
    {
        $res = $method === 'GET' ? $this->get($path) : $this->post($path, []);
        self::assertSame(302, $res->statusCode(), "$method $path doit rediriger vers /admin/connexion sans session.");
        self::assertSame('/admin/connexion', $res->headers()['Location'] ?? null);
    }

    /**
     * @param array<string, mixed> $post
     */
    protected function assertCsrfRejected(string $path, array $post = []): void
    {
        $middleware = $this->container->get(\App\Core\Security\CsrfMiddleware::class);
        $request = $this->makeRequest('POST', $path, [], $post);
        try {
            $middleware->process($request, static fn (\App\Core\Http\Request $r): Response => Response::html('OK'));
            self::fail("POST $path sans jeton CSRF doit lever une HttpException 403.");
        } catch (\App\Core\Http\HttpException $exception) {
            self::assertSame(403, $exception->statusCode(), "POST $path sans jeton CSRF doit renvoyer 403.");
        }
    }

    protected function assertRouteRole(string $routeName, AccountRole $expected): void
    {
        $collector = $this->container->get(RouteCollector::class);
        foreach ($collector->all() as $route) {
            if ($route->name === $routeName) {
                self::assertSame($expected, $route->role, "Rôle inattendu pour la route $routeName.");

                return;
            }
        }
        self::fail("Route introuvable : $routeName");
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     */
    protected function makeRequest(string $method, string $path, array $query = [], array $post = []): \App\Core\Http\Request
    {
        return new \App\Core\Http\Request($method, $path, $query, $post, [], ['host' => 'localhost'], [], '', '127.0.0.1', false);
    }

    protected function assertHtmlOk(Response $response): void
    {
        self::assertSame(200, $response->statusCode());
        self::assertNotSame('', trim($response->content()));
    }
}
