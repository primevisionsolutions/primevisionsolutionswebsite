<?php

declare(strict_types=1);

namespace App\Tests\Unit\Chatbot;

use App\Chatbot\Service\ApiKeyVault;
use App\Shared\Security\SecretCipher;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le chiffrement de la clé d'API et son masquage.
 */
final class ApiKeyVaultTest extends TestCase
{
    public function testKeyIsEncryptedAndOnlyItsLastFourCharactersAreKept(): void
    {
        $vault = new ApiKeyVault(new SecretCipher(str_repeat('ab', 32), 'AI_ENCRYPTION_KEY'));

        $cipher = $vault->seal('gsk_1234567890abcdef');

        self::assertStringNotContainsString('gsk_', $cipher);
        self::assertSame('gsk_1234567890abcdef', $vault->open($cipher));
        self::assertSame('cdef', $vault->hint('gsk_1234567890abcdef'));
        self::assertTrue($vault->isAvailable());
    }

    public function testVaultWithoutKeyIsUnavailable(): void
    {
        $vault = new ApiKeyVault(new SecretCipher('', 'AI_ENCRYPTION_KEY'));

        self::assertFalse($vault->isAvailable());
    }
}
