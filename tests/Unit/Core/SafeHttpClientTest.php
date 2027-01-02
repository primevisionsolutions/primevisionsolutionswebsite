<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Http\SafeHttpClient;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

/**
 * Vérifie, sans réseau, le refus du http et l'adresse imposée à la connexion.
 */
final class SafeHttpClientTest extends TestCase
{
    public function testJsonPostRefusesPlainHttp(): void
    {
        $this->expectException(RuntimeException::class);

        (new SafeHttpClient())->postJson('http://93.184.216.34/v1', []);
    }

    public function testCheckedAddressIsImposedAndNoProxyIsUsed(): void
    {
        $method = new ReflectionMethod(SafeHttpClient::class, 'pinningOptions');

        $ipv4 = $method->invoke(new SafeHttpClient(), 'https://api.example.com/v1', '93.184.216.34');
        $ipv6 = $method->invoke(new SafeHttpClient(), 'https://api.example.com:8443/v1', '2606:2800:220:1::1');

        self::assertSame(['api.example.com:443:93.184.216.34'], $ipv4[CURLOPT_RESOLVE]);
        self::assertSame('', $ipv4[CURLOPT_PROXY]);
        self::assertSame(['api.example.com:8443:[2606:2800:220:1::1]'], $ipv6[CURLOPT_RESOLVE]);
    }
}
