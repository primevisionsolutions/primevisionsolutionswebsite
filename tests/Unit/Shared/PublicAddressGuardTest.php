<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Core\Log\Logger;
use App\SiteAudit\Http\AuditFetchException;
use App\Shared\Security\PublicAddressGuard;
use App\Shared\Security\UnsafeAddressException;
use App\SiteAudit\Http\SafeHttpFetcher;
use App\SiteAudit\Http\UrlNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Vérifie le filtrage SSRF des adresses IP et le blocage des redirections vers des adresses internes.
 */
final class PublicAddressGuardTest extends TestCase
{
    private PublicAddressGuard $guard;

    protected function setUp(): void
    {
        $this->guard = new PublicAddressGuard();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blockedIps(): iterable
    {
        // IPv4 privées / locales / réservées
        yield 'ipv4 loopback' => ['127.0.0.1'];
        yield 'ipv4 loopback range' => ['127.42.0.9'];
        yield 'ipv4 zero' => ['0.0.0.0'];
        yield 'ipv4 10/8' => ['10.0.0.1'];
        yield 'ipv4 172.16/12' => ['172.16.5.1'];
        yield 'ipv4 192.168/16' => ['192.168.1.1'];
        yield 'ipv4 link-local / cloud metadata' => ['169.254.169.254'];
        yield 'ipv4 CGNAT 100.64/10' => ['100.64.0.1'];
        yield 'ipv4 IETF 192.0.0/24' => ['192.0.0.1'];
        yield 'ipv4 TEST-NET-1' => ['192.0.2.1'];
        yield 'ipv4 6to4 anycast' => ['192.88.99.1'];
        yield 'ipv4 benchmarking' => ['198.18.0.1'];
        yield 'ipv4 TEST-NET-2' => ['198.51.100.1'];
        yield 'ipv4 TEST-NET-3' => ['203.0.113.1'];
        yield 'ipv4 multicast' => ['224.0.0.1'];
        yield 'ipv4 reserved' => ['240.0.0.1'];

        // IPv6 privées / locales / réservées
        yield 'ipv6 loopback' => ['::1'];
        yield 'ipv6 unspecified' => ['::'];
        yield 'ipv6 ULA fc00' => ['fc00::1'];
        yield 'ipv6 ULA fd00' => ['fd12:3456::1'];
        yield 'ipv6 link-local' => ['fe80::1'];
        yield 'ipv6 multicast' => ['ff02::1'];
        yield 'ipv6 documentation' => ['2001:db8::1'];
        yield 'ipv6 Teredo' => ['2001:0000:4136:e378:8000:63bf:3fff:fdd2'];
        yield 'ipv6 NAT64 loopback' => ['64:ff9b::127.0.0.1'];
        yield 'ipv6 6to4' => ['2002:7f00:1::'];
        yield 'ipv6 discard-only' => ['100::1'];

        // IPv4 déguisée en IPv6
        yield 'ipv4-mapped loopback' => ['::ffff:127.0.0.1'];
        yield 'ipv4-mapped private' => ['::ffff:192.168.1.1'];
        yield 'ipv4-mapped 10/8' => ['::ffff:10.0.0.1'];
        yield 'ipv4-mapped hex loopback' => ['::ffff:7f00:1'];
        yield 'ipv4-compatible loopback' => ['::127.0.0.1'];
    }

    #[DataProvider('blockedIps')]
    public function testBlockedIpsAreRejected(string $ip): void
    {
        self::assertFalse($this->guard->isPublicIp($ip), $ip . ' aurait dû être refusée.');

        try {
            $this->guard->resolvePublicIp($ip);
            self::fail($ip . ' aurait dû lever UnsafeAddressException(adresse_privee).');
        } catch (UnsafeAddressException $e) {
            self::assertSame('adresse_privee', $e->errorKey);
        }
    }

    public function testPublicIpsAreAccepted(): void
    {
        self::assertTrue($this->guard->isPublicIp('93.184.216.34'));
        self::assertSame('93.184.216.34', $this->guard->resolvePublicIp('93.184.216.34'));
        self::assertTrue($this->guard->isPublicIp('2606:2800:220:1:248:1893:25c8:1946'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function internalHostsAndRedirects(): iterable
    {
        yield 'localhost' => ['http://localhost/admin'];
        yield 'dot local' => ['http://router.local/'];
        yield 'dot internal' => ['http://metadata.internal/'];
        yield 'ipv4 loopback url' => ['http://127.0.0.1/secret'];
        yield 'ipv6 mapped url' => ['http://[::ffff:127.0.0.1]/secret'];
        yield 'ipv4 private url' => ['http://10.0.0.5/'];
    }

    #[DataProvider('internalHostsAndRedirects')]
    public function testRedirectToInternalTargetIsBlockedWithoutNetwork(string $location): void
    {
        $normalizer = new UrlNormalizer();
        $logDir = sys_get_temp_dir() . '/pv_audit_guard_' . bin2hex(random_bytes(4));
        $fetcher = new SafeHttpFetcher($this->guard, $normalizer, new Logger($logDir));

        $resolveRedirect = new ReflectionMethod($fetcher, 'resolveRedirect');
        $normalizeHopTarget = new ReflectionMethod($fetcher, 'normalizeHopTarget');

        try {
            /** @var string $redirectUrl */
            $redirectUrl = $resolveRedirect->invoke($fetcher, 'https://example.com/', 'https', $location);

            try {
                /** @var array{host: string} $target */
                $target = $normalizeHopTarget->invoke($fetcher, $redirectUrl, true);
                $this->guard->resolvePublicIp($target['host']);
                self::fail('Redirection interne non bloquée : ' . $location);
            } catch (AuditFetchException|UnsafeAddressException $e) {
                self::assertContains($e->errorKey, ['adresse_privee', 'injoignable']);
            }
        } finally {
            @rmdir($logDir);
        }
    }

    public function testUrlNormalizerRejectsCredentialsAndNonStandardPorts(): void
    {
        $normalizer = new UrlNormalizer();

        foreach (['https://user:pass@example.com/', 'https://example.com:8080/', 'ftp://example.com/file'] as $bad) {
            try {
                $normalizer->normalize($bad);
                self::fail('URL invalide acceptée : ' . $bad);
            } catch (AuditFetchException $e) {
                self::assertSame('url_invalide', $e->errorKey);
            }
        }
    }
}
