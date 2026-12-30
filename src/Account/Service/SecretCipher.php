<?php

declare(strict_types=1);

namespace App\Account\Service;

use RuntimeException;

/**
 * Chiffre et déchiffre les secrets TOTP avec libsodium (XSalsa20-Poly1305).
 */
final class SecretCipher
{
    public function __construct(
        private readonly string $hexKey,
    ) {
    }

    public function encrypt(string $plaintext): string
    {
        $key = $this->resolveKey();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($plaintext, $nonce, $key);
        sodium_memzero($key);

        return base64_encode($nonce . $ciphertext);
    }

    public function decrypt(string $encoded): string
    {
        $key = $this->resolveKey();
        $decoded = base64_decode($encoded, true);
        if ($decoded === false || strlen($decoded) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            sodium_memzero($key);
            throw new RuntimeException('Secret TOTP chiffré invalide ou corrompu.');
        }

        $nonce = substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);
        sodium_memzero($key);

        if ($plaintext === false) {
            throw new RuntimeException('Impossible de déchiffrer le secret TOTP avec TOTP_ENCRYPTION_KEY.');
        }

        return $plaintext;
    }

    private function resolveKey(): string
    {
        $trimmed = trim($this->hexKey);
        if (preg_match('/\A[0-9a-fA-F]{64}\z/', $trimmed) !== 1) {
            throw new RuntimeException(
                'TOTP_ENCRYPTION_KEY absente ou invalide : 64 caractères hexadécimaux (32 octets) sont requis.',
            );
        }

        $binary = hex2bin($trimmed);
        if ($binary === false || strlen($binary) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException(
                'TOTP_ENCRYPTION_KEY absente ou invalide : 64 caractères hexadécimaux (32 octets) sont requis.',
            );
        }

        return $binary;
    }
}
