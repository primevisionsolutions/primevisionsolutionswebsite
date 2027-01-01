<?php

declare(strict_types=1);

namespace App\Tests\Unit\Chatbot;

use App\Chatbot\Service\ProviderUrlPolicy;
use App\Shared\Security\PublicAddressGuard;
use App\Shared\Security\UnsafeAddressException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie que seules les adresses https publiques sont acceptées pour un fournisseur.
 */
final class ProviderUrlPolicyTest extends TestCase
{
    private ProviderUrlPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new ProviderUrlPolicy(new PublicAddressGuard());
    }

    /** @return iterable<string, array{string}> */
    public static function refusedUrls(): iterable
    {
        yield 'http' => ['http://93.184.216.34/v1'];
        yield 'ftp' => ['ftp://93.184.216.34/v1'];
        yield 'identifiants' => ['https://user:pass@93.184.216.34/v1'];
        yield 'paramètres' => ['https://93.184.216.34/v1?key=1'];
        yield 'ancre' => ['https://93.184.216.34/v1#a'];
        yield 'localhost' => ['https://localhost/v1'];
        yield 'point local' => ['https://serveur.local/v1'];
        yield 'point interne' => ['https://metadata.internal/v1'];
        yield 'boucle locale' => ['https://127.0.0.1/v1'];
        yield 'boucle écrite en entier' => ['https://2130706433/v1'];
        yield 'privée 10' => ['https://10.0.0.1/v1'];
        yield 'privée 192.168' => ['https://192.168.1.1/v1'];
        yield 'lien local' => ['https://169.254.169.254/latest'];
        yield 'ipv6 locale' => ['https://[::1]/v1'];
        yield 'point final' => ['https://93.184.216.34./v1'];
        yield 'espace' => ['https://93.184.216.34/v 1'];
        yield 'vide' => [''];
    }

    #[DataProvider('refusedUrls')]
    public function testUnsafeUrlIsRefused(string $url): void
    {
        $this->expectException(UnsafeAddressException::class);

        $this->policy->pinnedAddress($url);
    }

    public function testPublicHttpsUrlGivesTheAddressToPin(): void
    {
        self::assertSame('93.184.216.34', $this->policy->pinnedAddress('https://93.184.216.34/openai/v1'));
    }
}
