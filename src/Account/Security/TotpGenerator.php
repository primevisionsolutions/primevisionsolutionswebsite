<?php

declare(strict_types=1);

namespace App\Account\Security;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use InvalidArgumentException;

/**
 * Génère et vérifie des codes TOTP (RFC 6238 : 6 chiffres, 30 s, SHA-1) ainsi que leur QR code SVG.
 */
final class TotpGenerator
{
    public const int PERIOD_SECONDS = 30;
    public const int DIGITS = 6;
    private const int WINDOW_STEPS = 1;
    private const string BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes($bytes));
    }

    public function formatSecret(string $secret): string
    {
        $clean = $this->normalizeSecret($secret);

        return trim(chunk_split($clean, 4, ' '));
    }

    public function provisioningUri(
        string $secret,
        string $accountEmail,
        string $issuer = 'Prime Vision Solutions',
    ): string {
        $clean = $this->normalizeSecret($secret);
        $label = rawurlencode($issuer . ':' . trim($accountEmail));
        $query = http_build_query([
            'secret' => $clean,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD_SECONDS,
        ], '', '&', PHP_QUERY_RFC3986);

        return sprintf('otpauth://totp/%s?%s', $label, $query);
    }

    public function qrCodeSvg(string $provisioningUri, int $size = 200): string
    {
        $qrCode = new QrCode(
            data: $provisioningUri,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 0,
            roundBlockSizeMode: RoundBlockSizeMode::None,
            foregroundColor: new Color(6, 18, 48),
            backgroundColor: new Color(255, 255, 255),
        );

        $writer = new SvgWriter();
        $result = $writer->write($qrCode, null, null, [
            SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
        ]);

        return $result->getString();
    }

    public function qrCodeDataUri(string $provisioningUri, int $size = 200): string
    {
        $qrCode = new QrCode(
            data: $provisioningUri,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 0,
            roundBlockSizeMode: RoundBlockSizeMode::None,
            foregroundColor: new Color(6, 18, 48),
            backgroundColor: new Color(255, 255, 255),
        );

        $writer = new SvgWriter();
        $result = $writer->write($qrCode, null, null, [
            SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
        ]);

        return $result->getDataUri();
    }

    /**
     * Retourne le numéro de période accepté (avec tolérance ±1) ou null si le code est invalide.
     */
    public function verify(string $secret, string $code, ?int $timestamp = null): ?int
    {
        $cleanCode = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($cleanCode) !== self::DIGITS) {
            return null;
        }

        $binaryKey = $this->base32Decode($this->normalizeSecret($secret));
        if ($binaryKey === '') {
            return null;
        }

        $currentStep = intdiv($timestamp ?? time(), self::PERIOD_SECONDS);
        $matchedStep = null;

        for ($offset = -self::WINDOW_STEPS; $offset <= self::WINDOW_STEPS; $offset++) {
            $step = $currentStep + $offset;
            $expected = $this->codeForStep($binaryKey, $step);
            if (hash_equals($expected, $cleanCode)) {
                $matchedStep = $step;
            }
        }

        return $matchedStep;
    }

    public function codeForStep(string $binaryKey, int $step): string
    {
        $counter = pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF);
        $hmac = hash_hmac('sha1', $counter, $binaryKey, true);
        $offset = ord($hmac[19]) & 0x0F;
        $truncated = (
            ((ord($hmac[$offset]) & 0x7F) << 24)
            | ((ord($hmac[$offset + 1]) & 0xFF) << 16)
            | ((ord($hmac[$offset + 2]) & 0xFF) << 8)
            | (ord($hmac[$offset + 3]) & 0xFF)
        );
        $otp = $truncated % (10 ** self::DIGITS);

        return str_pad((string) $otp, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function normalizeSecret(string $secret): string
    {
        return strtoupper((string) preg_replace('/[^a-zA-Z2-7]/', '', $secret));
    }

    private function base32Encode(string $binary): string
    {
        $bits = '';
        $length = strlen($binary);
        for ($i = 0; $i < $length; $i++) {
            $bits .= str_pad(decbin(ord($binary[$i])), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        $chunks = str_split($bits, 5);
        foreach ($chunks as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $encoded .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $encoded;
    }

    private function base32Decode(string $encoded): string
    {
        if ($encoded === '') {
            return '';
        }

        $bits = '';
        $length = strlen($encoded);
        for ($i = 0; $i < $length; $i++) {
            $position = strpos(self::BASE32_ALPHABET, $encoded[$i]);
            if ($position === false) {
                throw new InvalidArgumentException('Caractère Base32 invalide dans le secret TOTP.');
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $binary = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $binary .= chr((int) bindec($byte));
            }
        }

        return $binary;
    }
}
