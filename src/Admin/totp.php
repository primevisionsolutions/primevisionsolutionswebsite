<?php
declare(strict_types=1);

// Double authentification TOTP (RFC 6238) compatible Google Authenticator, Microsoft Authenticator,
// 1Password, Bitwarden, Aegis… Aucune dépendance externe.

const TOTP_PERIOD = 30;
const TOTP_DIGITS = 6;

/** @deprecated Utiliser \App\Admin\Totp::base32Encode(). */
function totp_base32_encode(string $bin): string  { return \App\Admin\Totp::base32Encode($bin); }

/** @deprecated Utiliser \App\Admin\Totp::base32Decode(). */
function totp_base32_decode(string $b32): string  { return \App\Admin\Totp::base32Decode($b32); }

/** @deprecated Utiliser \App\Admin\Totp::newSecret(). */
function totp_new_secret(): string  { return \App\Admin\Totp::newSecret(); }

/** @deprecated Utiliser \App\Admin\Totp::code(). */
function totp_code(string $secretB32, int $step): string  { return \App\Admin\Totp::code($secretB32, $step); }

/** @deprecated Utiliser \App\Admin\Totp::verify(). */
function totp_verify(string $secretB32, string $code, ?int $lastStep = null, ?int $now = null): ?int  { return \App\Admin\Totp::verify($secretB32, $code, $lastStep, $now); }

/** @deprecated Utiliser \App\Admin\Totp::uri(). */
function totp_uri(string $secretB32, string $account, string $issuer = 'Prime Vision Solutions'): string  { return \App\Admin\Totp::uri($secretB32, $account, $issuer); }

/** @deprecated Utiliser \App\Admin\Totp::formatSecret(). */
function totp_format_secret(string $secretB32): string  { return \App\Admin\Totp::formatSecret($secretB32); }
