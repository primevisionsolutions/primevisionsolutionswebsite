<?php

declare(strict_types=1);

namespace App\SiteAudit\Http;

/**
 * Vérifie que toutes les adresses IP d'un domaine sont publiques avant toute connexion sortante.
 */
final class PublicAddressGuard
{
    /** @var list<string> */
    private const array BLOCKED_SUFFIXES = ['.local', '.internal', '.localhost', '.lan', '.home.arpa'];

    public function resolvePublicIp(string $host): string
    {
        $normalized = rtrim(strtolower(trim($host, "[] \t")), '.');
        if ($normalized === '' || $normalized === 'localhost' || $this->hasBlockedSuffix($normalized)) {
            throw new AuditFetchException('adresse_privee');
        }

        if (filter_var($normalized, FILTER_VALIDATE_IP) !== false) {
            if (!$this->isPublicIp($normalized)) {
                throw new AuditFetchException('adresse_privee');
            }

            return $normalized;
        }

        $candidate = null;
        $hasAnyRecord = false;

        $ipv4List = gethostbynamel($normalized);
        if (is_array($ipv4List) && $ipv4List !== []) {
            $hasAnyRecord = true;
            foreach ($ipv4List as $ip) {
                if (!$this->isPublicIp($ip)) {
                    throw new AuditFetchException('adresse_privee');
                }
            }
            $candidate = $ipv4List[0];
        }

        if (function_exists('dns_get_record')) {
            $aaaaRecords = @dns_get_record($normalized, DNS_AAAA);
            if (is_array($aaaaRecords) && $aaaaRecords !== []) {
                $hasAnyRecord = true;
                foreach ($aaaaRecords as $record) {
                    $ipv6 = (string) ($record['ipv6'] ?? '');
                    if ($ipv6 === '' || !$this->isPublicIp($ipv6)) {
                        throw new AuditFetchException('adresse_privee');
                    }
                    $candidate ??= $ipv6;
                }
            }
        }

        if (!$hasAnyRecord || $candidate === null) {
            throw new AuditFetchException('injoignable');
        }

        return $candidate;
    }

    public function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        $bin = @inet_pton($ip);
        if (!is_string($bin)) {
            return false;
        }

        if (strlen($bin) === 4) {
            return $this->isPublicIpv4($bin);
        }

        if (strlen($bin) === 16) {
            return $this->isPublicIpv6($bin);
        }

        return false;
    }

    private function isPublicIpv4(string $bin): bool
    {
        $b0 = ord($bin[0]);
        $b1 = ord($bin[1]);
        $b2 = ord($bin[2]);

        if ($b0 === 0 || $b0 === 127) {
            return false;
        }
        // Carrier-Grade NAT 100.64.0.0/10
        if ($b0 === 100 && ($b1 & 0xC0) === 64) {
            return false;
        }
        // IETF / TEST-NET / 6to4 anycast (192.0.0.0/24, 192.0.2.0/24, 192.88.99.0/24)
        if ($b0 === 192 && (($b1 === 0 && ($b2 === 0 || $b2 === 2)) || ($b1 === 88 && $b2 === 99))) {
            return false;
        }
        // Benchmarking 198.18.0.0/15 et TEST-NET-2 198.51.100.0/24
        if ($b0 === 198 && ($b1 === 18 || $b1 === 19 || ($b1 === 51 && $b2 === 100))) {
            return false;
        }
        // TEST-NET-3 203.0.113.0/24
        if ($b0 === 203 && $b1 === 0 && $b2 === 113) {
            return false;
        }
        // Multicast 224.0.0.0/4 et réservé 240.0.0.0/4
        if ($b0 >= 224) {
            return false;
        }

        return true;
    }

    private function isPublicIpv6(string $bin): bool
    {
        $b0 = ord($bin[0]);
        $b1 = ord($bin[1]);

        // Multicast ff00::/8
        if ($b0 === 0xFF) {
            return false;
        }
        // ULA fc00::/7
        if (($b0 & 0xFE) === 0xFC) {
            return false;
        }
        // Link-local fe80::/10 et site-local fec0::/10
        if ($b0 === 0xFE && ($b1 & 0x80) === 0x80) {
            return false;
        }
        // IPv4-mapped ::ffff:0:0/96 et IPv4-compatible ::/96
        if (
            substr($bin, 0, 12) === str_repeat("\x00", 10) . "\xff\xff"
            || substr($bin, 0, 12) === str_repeat("\x00", 12)
        ) {
            return false;
        }
        // NAT64 64:ff9b::/96 et 64:ff9b:1::/48
        if (substr($bin, 0, 4) === "\x00\x64\xff\x9b") {
            return false;
        }
        // 6to4 2002::/16 (embarque une IPv4)
        if ($b0 === 0x20 && $b1 === 0x02) {
            return false;
        }
        // Teredo 2001:0000::/32 et documentation 2001:db8::/32
        if (substr($bin, 0, 4) === "\x20\x01\x00\x00" || substr($bin, 0, 4) === "\x20\x01\x0d\xb8") {
            return false;
        }
        // Discard-only 100::/64
        if (substr($bin, 0, 8) === "\x01\x00\x00\x00\x00\x00\x00\x00") {
            return false;
        }

        return true;
    }

    private function hasBlockedSuffix(string $host): bool
    {
        foreach (self::BLOCKED_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
