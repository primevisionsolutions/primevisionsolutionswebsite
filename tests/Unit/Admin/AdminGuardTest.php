<?php

declare(strict_types=1);

namespace App\Tests\Unit\Admin;

use App\Admin\AdminDirectory;
use App\Admin\AdminGuard;
use App\Http\Session\ArraySession;
use App\Support\Clock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AdminGuardTest extends TestCase
{
    public const NOW = 1_800_000_000;

    private int $regenerations = 0;

    /** @param array<int, array<string, mixed>> $accounts */
    private function guard(ArraySession $session, array $accounts = [], bool $ready = true): AdminGuard
    {
        $directory = new class ($accounts, $ready) implements AdminDirectory {
            /** @param array<int, array<string, mixed>> $accounts */
            public function __construct(private readonly array $accounts, private readonly bool $ready) {}

            public function isReady(): bool
            {
                return $this->ready;
            }

            public function activeCount(): int
            {
                return count($this->accounts);
            }

            public function find(int $id): ?array
            {
                return $this->accounts[$id] ?? null;
            }

            public function passwordFingerprint(string $passwordHash): string
            {
                return 'fp-'.$passwordHash;
            }
        };
        $clock = new class implements Clock {
            public function now(): DateTimeImmutable
            {
                return (new DateTimeImmutable())->setTimestamp(AdminGuardTest::NOW);
            }
        };

        return new AdminGuard($directory, $session, function (): void {
            $this->regenerations++;
        }, $clock);
    }

    /** @return array<int, array<string, mixed>> */
    private function accounts(bool $active = true): array
    {
        return [7 => ['id' => 7, 'password_hash' => 'h1', 'is_active' => $active ? 1 : 0, 'role' => 'super_admin']];
    }

    public function testRedirectsWhenNotConfiguredOrNoAccountOrNotLoggedIn(): void
    {
        self::assertSame('/admin/login.php', $this->guard(new ArraySession(), $this->accounts(), false)->check()->redirect);
        self::assertSame('/admin/setup.php', $this->guard(new ArraySession(), [])->check()->redirect);
        self::assertSame('/admin/login.php', $this->guard(new ArraySession(['uid' => 7]), $this->accounts())->check()->redirect);
    }

    public function testGrantsAccessAndRefreshesTheSession(): void
    {
        $session = new ArraySession(['ok' => true, 'uid' => 7, 'last_seen' => self::NOW - 60, 'regen_at' => self::NOW - 1000]);
        $access = $this->guard($session, $this->accounts())->check();

        self::assertNull($access->redirect);
        self::assertSame(7, $access->user['id'] ?? null);
        self::assertSame('fp-h1', $session->get('pwh'));
        self::assertSame(self::NOW, $session->get('last_seen'));
        self::assertSame(self::NOW, $session->get('regen_at'));
        self::assertSame(1, $this->regenerations, 'identifiant renouvelé toutes les 15 minutes');
    }

    public function testIdleSessionExpires(): void
    {
        $session = new ArraySession(['ok' => true, 'uid' => 7, 'last_seen' => self::NOW - AdminGuard::IDLE_TIMEOUT - 1]);

        self::assertSame('/admin/login.php', $this->guard($session, $this->accounts())->check()->redirect);
        self::assertSame(['fl' => ['Votre session a expiré après 2 heures d’inactivité. Veuillez vous reconnecter.', 'err']], $session->all());
        self::assertSame(1, $this->regenerations);
    }

    public function testDisabledAccountOrChangedPasswordEndsTheSession(): void
    {
        $disabled = new ArraySession(['ok' => true, 'uid' => 7]);
        self::assertSame('/admin/login.php', $this->guard($disabled, $this->accounts(false))->check()->redirect);
        self::assertSame([], $disabled->all());

        $changed = new ArraySession(['ok' => true, 'uid' => 7, 'pwh' => 'fp-ancien']);
        self::assertSame('/admin/login.php', $this->guard($changed, $this->accounts())->check()->redirect);
        self::assertSame([], $changed->all());
    }
}
