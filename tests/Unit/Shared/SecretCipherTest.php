<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Security\SecretCipher;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Vérifie le chiffrement réversible des secrets et le refus des clés absentes.
 */
final class SecretCipherTest extends TestCase
{
    public function testEncryptedSecretIsUnreadableAndCanBeDecrypted(): void
    {
        $cipher = new SecretCipher(str_repeat('ab', 32), 'AI_ENCRYPTION_KEY');

        $encrypted = $cipher->encrypt('cle-secrete-1234');

        self::assertStringNotContainsString('cle-secrete', $encrypted);
        self::assertSame('cle-secrete-1234', $cipher->decrypt($encrypted));
    }

    public function testAnotherKeyCannotDecrypt(): void
    {
        $encrypted = (new SecretCipher(str_repeat('ab', 32), 'AI_ENCRYPTION_KEY'))->encrypt('secret');

        $this->expectException(RuntimeException::class);
        (new SecretCipher(str_repeat('cd', 32), 'AI_ENCRYPTION_KEY'))->decrypt($encrypted);
    }

    public function testMissingKeyNamesTheVariable(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('AI_ENCRYPTION_KEY');

        (new SecretCipher('', 'AI_ENCRYPTION_KEY'))->encrypt('secret');
    }
}
