<?php

declare(strict_types=1);

namespace App\Tests\Functional\Account;

use App\Account\Contract\CurrentAccountInterface;
use App\Account\Entity\Account;
use App\Account\Repository\AccountRepository;
use App\Account\Security\CurrentAccount;
use App\Account\Security\TotpGenerator;
use App\Core\Http\Request;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Shared\Security\SecretCipher;
use App\Tests\Functional\FunctionalTestCase;
use ReflectionProperty;

/**
 * Socle des tests de comptes : vraie session de compte connecté, comme sur le web.
 */
abstract class AccountTestCase extends FunctionalTestCase
{
    protected const string PASSWORD = 'MotDePasse-Test-123';

    /** Secret TOTP de test (base32 de « 12345678901234567890 », RFC 6238). */
    protected const string SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    protected AccountRepository $accounts;

    protected CurrentAccount $current;

    protected Session $session;

    /** @var list<int> */
    private array $created = [];

    /** @var list<int> */
    private array $suspended = [];

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->clearRateLimits();
        $this->accounts = $this->container->get(AccountRepository::class);
        $this->session = $this->container->get(Session::class);
        $this->session->start(false);
        $this->current = new CurrentAccount($this->session, $this->accounts, 'test');
        $this->override(CurrentAccount::class, $this->current);
        $this->override(CurrentAccountInterface::class, $this->current);
    }

    protected function tearDown(): void
    {
        foreach ($this->suspended as $id) {
            $this->db->execute('UPDATE account SET is_active = 1 WHERE id = :id', ['id' => $id]);
        }
        foreach ($this->created as $id) {
            $this->db->execute('DELETE FROM activity_log WHERE account_id = :id', ['id' => $id]);
            $this->accounts->delete($id);
        }
        $this->created = [];
        $this->suspended = [];
        $this->clearRateLimits();
        $this->resetSession();
    }

    protected function override(string $id, object $instance): void
    {
        $property = new ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $property->getValue($this->container);
        $instances[$id] = $instance;
        $property->setValue($this->container, $instances);
    }

    protected function makeAccount(AccountRole $role = AccountRole::Admin, bool $active = true, bool $totp = false): Account
    {
        $email = 'acc_' . bin2hex(random_bytes(5)) . '@example.invalid';
        $id = $this->accounts->insert($email, 'Camille Essai', password_hash(self::PASSWORD, PASSWORD_DEFAULT), $role, $active);
        $this->created[] = $id;
        if ($totp) {
            $this->accounts->updateTotp($id, $this->container->get(SecretCipher::class)->encrypt(self::SECRET));
        }

        return $this->reload($id);
    }

    protected function track(int $id): void
    {
        $this->created[] = $id;
    }

    protected function reload(int $id): Account
    {
        $account = $this->accounts->findById($id);
        self::assertNotNull($account);

        return $account;
    }

    /** Désactive les autres administrateurs, le temps d'un test sur « le dernier administrateur ». */
    protected function onlyAdmin(Account $kept): void
    {
        foreach ($this->accounts->findAll(null, true) as $other) {
            if ($other->id !== $kept->id && $other->role === AccountRole::Admin) {
                $this->suspended[] = $other->id;
                $this->db->execute('UPDATE account SET is_active = 0 WHERE id = :id', ['id' => $other->id]);
            }
        }
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $query
     */
    protected function request(array $post = [], array $query = [], string $ip = '127.0.0.1'): Request
    {
        return new Request($post === [] ? 'GET' : 'POST', '/admin', $query, $post, remoteAddr: $ip);
    }

    protected function code(int $offset = 0): string
    {
        $generator = new TotpGenerator();

        return $generator->codeForStep('12345678901234567890', intdiv(time(), TotpGenerator::PERIOD_SECONDS) + $offset);
    }

    protected function wrongCode(): string
    {
        $valid = [$this->code(-1), $this->code(0), $this->code(1), $this->code(2)];
        $candidate = 0;
        while (in_array(str_pad((string) $candidate, 6, '0', STR_PAD_LEFT), $valid, true)) {
            $candidate++;
        }

        return str_pad((string) $candidate, 6, '0', STR_PAD_LEFT);
    }
}
