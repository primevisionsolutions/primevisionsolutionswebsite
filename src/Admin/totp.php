<?php
declare(strict_types=1);

// Double authentification TOTP (RFC 6238) compatible Google Authenticator, Microsoft Authenticator,
// 1Password, Bitwarden, Aegis… Aucune dépendance externe.

const TOTP_PERIOD = 30;
const TOTP_DIGITS = 6;

function totp_base32_encode(string $bin): string {
  $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  $bits = '';
  foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
  $out = '';
  foreach (str_split($bits, 5) as $chunk) $out .= $alpha[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
  return $out;
}

function totp_base32_decode(string $b32): string {
  $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  $b32 = strtoupper((string)preg_replace('/[^A-Za-z2-7]/', '', $b32));
  $bits = '';
  foreach (str_split($b32) as $c) {
    $v = strpos($alpha, $c);
    if ($v === false) return '';
    $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
  }
  $out = '';
  foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
  return $out;
}

/** Nouveau secret aléatoire de 160 bits, encodé en Base32 (32 caractères). */
function totp_new_secret(): string {
  return totp_base32_encode(random_bytes(20));
}

function totp_code(string $secretB32, int $step): string {
  $key = totp_base32_decode($secretB32);
  if ($key === '') return '';
  $msg = pack('N*', 0, $step); // compteur 64 bits big-endian (pas de dépassement avant l'an 2106)
  $h = hash_hmac('sha1', $msg, $key, true);
  $o = ord($h[19]) & 0x0F;
  $n = ((ord($h[$o]) & 0x7F) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
  return str_pad((string)($n % (10 ** TOTP_DIGITS)), TOTP_DIGITS, '0', STR_PAD_LEFT);
}

/**
 * Vérifie un code (fenêtre de ±1 période pour absorber le décalage d'horloge).
 * Retourne le pas de temps accepté (à mémoriser contre le rejeu) ou null.
 */
function totp_verify(string $secretB32, string $code, ?int $lastStep = null, ?int $now = null): ?int {
  $code = (string)preg_replace('/\D+/', '', $code);
  if (strlen($code) !== TOTP_DIGITS || $secretB32 === '') return null;
  $step = intdiv($now ?? time(), TOTP_PERIOD);
  foreach ([0, -1, 1] as $d) {
    $s = $step + $d;
    if ($lastStep !== null && $s <= $lastStep) continue; // code déjà utilisé : rejeu refusé
    if (hash_equals(totp_code($secretB32, $s), $code)) return $s;
  }
  return null;
}

/** Lien otpauth:// à ouvrir sur mobile (ajout direct dans l'application d'authentification). */
function totp_uri(string $secretB32, string $account, string $issuer = 'Prime Vision Solutions'): string {
  return 'otpauth://totp/'.rawurlencode($issuer.':'.$account)
    .'?secret='.$secretB32.'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits='.TOTP_DIGITS.'&period='.TOTP_PERIOD;
}

/** Affichage lisible du secret par groupes de 4 caractères. */
function totp_format_secret(string $secretB32): string {
  return trim(chunk_split($secretB32, 4, ' '));
}
