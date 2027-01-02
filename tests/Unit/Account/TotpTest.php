<?php

declare(strict_types=1);

namespace App\Tests\Unit\Account;

use App\Account\Repository\AccountRepository;
use App\Account\Security\TotpGenerator;
use App\Account\Security\TotpReplayGuard;
use App\Core\Database\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie les vecteurs RFC 6238 (SHA-1) de TotpGenerator ainsi que l'anti-rejeu TotpReplayGuard.
 */
final class TotpTest extends TestCase
{
    // Secret ASCII "12345678901234567890" encodé en Base32 (RFC 6238 annexe B).
    private const string RFC_SECRET_BASE32 = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    private TotpGenerator $totp;

    protected function setUp(): void
    {
        $this->totp = new TotpGenerator();
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function rfc6238Vectors(): iterable
    {
        // Derniers 6 chiffres des vecteurs officiels RFC 6238 (SHA-1, période 30 s).
        yield 't=59' => [59, '287082'];
        yield 't=1111111109' => [1111111109, '081804'];
        yield 't=1111111111' => [1111111111, '050471'];
        yield 't=1234567890' => [1234567890, '005924'];
        yield 't=2000000000' => [2000000000, '279037'];
    }

    #[DataProvider('rfc6238Vectors')]
    public function testVerifyMatchesRfc6238TestVectors(int $timestamp, string $expectedCode): void
    {
        $step = $this->totp->verify(self::RFC_SECRET_BASE32, $expectedCode, $timestamp);
        self::assertSame(intdiv($timestamp, 30), $step);
    }

    public function testExpiredAndInvalidCodesAreRejected(): void
    {
        // Le code valide à t=59 (step 1) est périmé à t=150 (step 5, hors tolérance ±1).
        self::assertNull($this->totp->verify(self::RFC_SECRET_BASE32, '287082', 150));
        self::assertNull($this->totp->verify(self::RFC_SECRET_BASE32, '000000', 59));
        self::assertNull($this->totp->verify(self::RFC_SECRET_BASE32, '12345', 59));
    }

    public function testReplayGuardRefusesAlreadyUsedOrOlderStep(): void
    {
        $dbName = (string) ($_SERVER['DB_NAME'] ?? '');
        self::assertStringEndsWith('_test', $dbName);

        $db = new Database(
            host: (string) ($_SERVER['DB_HOST'] ?? '127.0.0.1'),
            port: (int) ($_SERVER['DB_PORT'] ?? 3306),
            name: $dbName,
            user: (string) ($_SERVER['DB_USER'] ?? 'root'),
            password: (string) ($_SERVER['DB_PASSWORD'] ?? ''),
        );

        $email = 'totp_test_' . bin2hex(random_bytes(6)) . '@example.invalid';
        $db->execute(
            'INSERT INTO account (email, display_name, password, role, is_active, created_at, updated_at)
             VALUES (:email, :name, :hash, :role, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['email' => $email, 'name' => 'Test TOTP', 'hash' => password_hash('Secret123456!', PASSWORD_DEFAULT), 'role' => 'editor'],
        );
        $accountId = $db->lastInsertId();

        try {
            $guard = new TotpReplayGuard(new AccountRepository($db));
            self::assertTrue($guard->consumeStep($accountId, 100));
            // Même étape ou étape antérieure refusées.
            self::assertFalse($guard->consumeStep($accountId, 100));
            self::assertFalse($guard->consumeStep($accountId, 99));
            // Étape suivante acceptée.
            self::assertTrue($guard->consumeStep($accountId, 101));
        } finally {
            $db->execute('DELETE FROM account WHERE id = :id', ['id' => $accountId]);
        }
    }
}
