<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Database\Database;
use App\Core\Security\RateLimiter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie consume, dépassement, release et clear de RateLimiter sur la base de test.
 */
final class RateLimiterTest extends TestCase
{
    private Database $db;
    private string $keyHash;

    protected function setUp(): void
    {
        $dbName = (string) ($_SERVER['DB_NAME'] ?? '');
        self::assertStringEndsWith('_test', $dbName);

        $this->db = new Database(
            host: (string) ($_SERVER['DB_HOST'] ?? '127.0.0.1'),
            port: (int) ($_SERVER['DB_PORT'] ?? 3306),
            name: $dbName,
            user: (string) ($_SERVER['DB_USER'] ?? 'root'),
            password: (string) ($_SERVER['DB_PASSWORD'] ?? ''),
        );
        $this->keyHash = hash('sha256', 'phpunit_rl_' . bin2hex(random_bytes(8)));
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM rate_limit_hit WHERE key_hash = :h', ['h' => $this->keyHash]);
    }

    public function testConsumeLimitReleaseAndClear(): void
    {
        $limiter = new RateLimiter($this->db, ['test_rule' => ['max' => 2, 'window' => 60]]);

        self::assertTrue($limiter->consume('test_rule', $this->keyHash));
        self::assertTrue($limiter->consume('test_rule', $this->keyHash));
        self::assertFalse($limiter->consume('test_rule', $this->keyHash));

        $limiter->release('test_rule', $this->keyHash);
        self::assertTrue($limiter->consume('test_rule', $this->keyHash));
        self::assertFalse($limiter->consume('test_rule', $this->keyHash));

        $limiter->clear('test_rule', $this->keyHash);
        self::assertTrue($limiter->consume('test_rule', $this->keyHash));
    }

    public function testUnknownLimiterThrows(): void
    {
        $limiter = new RateLimiter($this->db, []);
        $this->expectException(InvalidArgumentException::class);
        $limiter->consume('inexistant', $this->keyHash);
    }
}
