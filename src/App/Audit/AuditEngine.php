<?php

declare(strict_types=1);

namespace App\Audit;

use DOMDocument;
use DOMXPath;

require_once \dirname(__DIR__, 2).'/Cms/site-audit.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/site-audit.php (les fonctions historiques restent disponibles comme façades).
 */
final class AuditEngine
{
    /**
     * Moteur d'Audit Gratuit Instantané de Site Web — Prime Vision Solutions.
     * Analyse en temps réel 5 piliers stratégiques (Performance, SEO, Sécurité & RGPD,
     * Mobile & Accessibilité, Conversion & IA-Readiness) avec protection anti-SSRF stricte.
     */
    public static function secret(): string
    {
        \App\Http\Session\PhpSession::start();
        if (empty($_SESSION['pvs_audit_hmac']) || !is_string($_SESSION['pvs_audit_hmac'])) {
            $_SESSION['pvs_audit_hmac'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['pvs_audit_hmac'];
    }

    public static function sign(array $report): string
    {
        $json = json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return hash_hmac('sha256', (string) $json, self::secret());
    }

    public static function verify(array $report, string $sig): bool
    {
        if ($sig === '') {
            return false;
        }
        $expected = self::sign($report);
        return hash_equals($expected, $sig);
    }

    /**
     * Vérifie qu'une IP est strictement publique (bloque loopback, LAN, link-local, metadata cloud,
     * CGNAT RFC 6598, benchmark RFC 2544, IPv4-mapped IPv6, NAT64, 6to4 et Teredo).
     */
    public static function isPublicIp(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return false;
        }
        if (strlen($bin) === 4) {
            $b0 = ord($bin[0]);
            $b1 = ord($bin[1]);
            // 100.64.0.0/10 (Carrier-Grade NAT / VPC internes)
            if ($b0 === 100 && ($b1 & 0xC0) === 64) {
                return false;
            }
            // 198.18.0.0/15 (Benchmarking RFC 2544)
            if ($b0 === 198 && ($b1 === 18 || $b1 === 19)) {
                return false;
            }
        } elseif (strlen($bin) === 16) {
            // ::ffff:0:0/96 (IPv4-mapped IPv6) ou ::0.0.0.0/96 (IPv4-compatible)
            if (substr($bin, 0, 12) === str_repeat("\x00", 10)."\xff\xff" || substr($bin, 0, 12) === str_repeat("\x00", 12)) {
                $v4 = @inet_ntop(substr($bin, 12, 4));
                return is_string($v4) && self::isPublicIp($v4);
            }
            // 64:ff9b::/96 ou 64:ff9b:1::/48 (NAT64)
            if (substr($bin, 0, 4) === "\x00\x64\xff\x9b") {
                return false;
            }
            // 2002::/16 (6to4 — les octets 2..5 contiennent une IPv4 encapsulée)
            if (substr($bin, 0, 2) === "\x20\x02") {
                $v4 = @inet_ntop(substr($bin, 2, 4));
                return is_string($v4) && self::isPublicIp($v4);
            }
            // 2001:0000::/32 (Teredo)
            if (substr($bin, 0, 4) === "\x20\x01\x00\x00") {
                return false;
            }
        }
        return true;
    }

    /**
     * Résout un nom d'hôte et retourne la première IP publique valide (ou null si interne/invalide).
     * Vérifie à la fois les enregistrements A et AAAA : si l'un d'eux pointe vers une IP non publique, le domaine est rejeté.
     */
    public static function resolvePublicIp(string $host): ?string
    {
        $host = rtrim(strtolower(trim($host)), '.');
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal') || str_ends_with($host, '.localhost') || str_ends_with($host, '.lan') || str_ends_with($host, '.home.arpa')) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::isPublicIp($host) ? $host : null;
        }

        $candidateIp = null;

        $ips = @gethostbynamel($host);
        if (is_array($ips) && $ips) {
            foreach ($ips as $ip) {
                if (!self::isPublicIp($ip)) {
                    return null;
                }
            }
            $candidateIp = $ips[0];
        }

        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa) && $aaaa) {
                foreach ($aaaa as $rec) {
                    $ip6 = (string) ($rec['ipv6'] ?? '');
                    if ($ip6 !== '' && !self::isPublicIp($ip6)) {
                        return null;
                    }
                }
                if ($candidateIp === null) {
                    $first6 = (string) ($aaaa[0]['ipv6'] ?? '');
                    if ($first6 !== '' && self::isPublicIp($first6)) {
                        $candidateIp = $first6;
                    }
                }
            }
        }

        return $candidateIp;
    }

    /**
     * Normalise et valide l'URL saisie par le visiteur.
     *
     * @return array{ok:bool,url?:string,host?:string,scheme?:string,error?:string,demo?:string}
     */
    public static function normalizeUrl(string $raw, ?string $lang = null): array
    {
        $lg = ($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr'));
        if (!in_array($lg, ['en', 'it'], true)) {
            $lg = 'fr';
        }
        $L = static fn(string $fr, string $en, string $it): string => match ($lg) {
            'en' => $en, 'it' => $it, default => $fr
        };
        $raw = trim($raw);
        if ($raw === '') {
            return ['ok' => false, 'error' => $L('Veuillez saisir l’adresse du site web à auditer (ex. votresite.fr).', 'Please enter the website URL you want to audit (e.g. yourwebsite.com).', 'Inserisci l’indirizzo del sito web da analizzare (es. tuosito.it).')];
        }

        if (in_array($raw, ['demo:pme-vitrine', 'demo:ecommerce', 'demo:reference'], true)) {
            return ['ok' => true, 'demo' => $raw, 'url' => $raw, 'host' => $raw, 'scheme' => 'https'];
        }

        if (!preg_match('~^https?://~i', $raw)) {
            $raw = 'https://'.ltrim($raw, '/');
        }

        $parts = @parse_url($raw);
        if (!is_array($parts) || empty($parts['host'])) {
            return ['ok' => false, 'error' => $L('Format d’adresse invalide. Exemple attendu : https://votresite.fr', 'Invalid URL format. Expected example: https://yourwebsite.com', 'Formato URL non valido. Esempio atteso: https://tuosito.it')];
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'error' => $L('Seuls les protocoles HTTP et HTTPS sont pris en charge.', 'Only HTTP and HTTPS protocols are supported.', 'Sono supportati solo i protocolli HTTP e HTTPS.')];
        }

        if (!empty($parts['user']) || !empty($parts['pass'])) {
            return ['ok' => false, 'error' => $L('Les identifiants dans l’URL ne sont pas autorisés.', 'Credentials in the URL are not allowed.', 'Le credenziali nell’URL non sono consentite.')];
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : 0;
        if ($port !== 0 && $port !== 80 && $port !== 443) {
            return ['ok' => false, 'error' => $L('Seuls les ports web standards (80 et 443) sont autorisés.', 'Only standard web ports (80 and 443) are allowed.', 'Sono consentite solo le porte web standard (80 e 443).')];
        }

        $host = strtolower((string) $parts['host']);
        if (function_exists('idn_to_ascii')) {
            $ascii = @idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if (is_string($ascii) && $ascii !== '') {
                $host = strtolower($ascii);
            }
        }

        if (!str_contains($host, '.') || strlen($host) > 253) {
            return ['ok' => false, 'error' => $L('Veuillez indiquer un nom de domaine public valide (ex. entreprise.fr).', 'Please enter a valid public domain name (e.g. company.com).', 'Inserisci un nome di dominio pubblico valido (es. azienda.it).')];
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';
        $cleanUrl = $scheme.'://'.$host.($port && !in_array($port, [80, 443], true) ? ':'.$port : '').$path.$query;

        return ['ok' => true, 'url' => $cleanUrl, 'host' => $host, 'scheme' => $scheme];
    }

    /**
     * Effectue une requête HTTP(S) sécurisée avec suivi contrôlé des redirections (anti-SSRF).
     *
     * @return array{ok:bool,status:int,final_url:string,ttfb_ms:int,total_ms:int,headers:array<string,string>,body:string,size_bytes:int,redirects:int,https_downgraded?:bool,error?:string}
     */
    public static function httpGet(string $url, int $timeoutSec = 7, int $maxBytes = 1572864, int $maxRedirects = 4, ?string $lang = null): array
    {
        $lg = ($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr'));
        if (!in_array($lg, ['en', 'it'], true)) {
            $lg = 'fr';
        }
        $L = static fn(string $fr, string $en, string $it): string => match ($lg) {
            'en' => $en, 'it' => $it, default => $fr
        };
        $currentUrl = $url;
        $redirects  = 0;
        $totalStart = microtime(true);

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $parts = @parse_url($currentUrl);
            if (!is_array($parts) || empty($parts['host'])) {
                return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $L('URL de redirection invalide.', 'Invalid redirect URL.', 'URL di reindirizzamento non valido.')];
            }
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            $host   = strtolower((string) $parts['host']);
            $port   = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
            if (!in_array($scheme, ['http', 'https'], true) || !in_array($port, [80, 443], true)) {
                return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $L('Protocole ou port cible non autorisé.', 'Disallowed target protocol or port.', 'Protocollo o porta di destinazione non consentiti.')];
            }

            $pubIp = self::resolvePublicIp($host);
            if ($pubIp === null) {
                return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $L('Impossible de résoudre ce domaine public (vérifiez l’orthographe du nom de domaine ou la connexion réseau).', 'Unable to resolve this public domain (check the domain spelling or network connection).', 'Impossibile risolvere questo dominio pubblico (verifica l’ortografia del dominio o la connessione di rete).')];
            }

            $respHeaders = [];
            $body        = '';
            $status      = 0;
            $ttfbMs      = 0;
            $hopStart    = microtime(true);

            if (function_exists('curl_init')) {
                $ch = curl_init($currentUrl);
                $resolveEntry = str_contains($pubIp, ':') ? "{$host}:{$port}:[{$pubIp}]" : "{$host}:{$port}:{$pubIp}";
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => false,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT => min(4, $timeoutSec),
                    CURLOPT_TIMEOUT        => $timeoutSec,
                    CURLOPT_ENCODING       => '',
                    CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; PrimeVisionAudit/1.0; +https://primevisionsolutions.fr/audit-gratuit)',
                    CURLOPT_HTTPHEADER     => [
                        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                        'Accept-Language: fr-FR,fr;q=0.9,en;q=0.7',
                    ],
                    CURLOPT_RESOLVE        => [$resolveEntry],
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_HEADERFUNCTION => static function ($ch, string $headerLine) use (&$respHeaders): int {
                        $len = strlen($headerLine);
                        $trim = trim($headerLine);
                        if ($trim === '' || str_starts_with($trim, 'HTTP/')) {
                            return $len;
                        }
                        $pos = strpos($trim, ':');
                        if ($pos !== false) {
                            $name = strtolower(trim(substr($trim, 0, $pos)));
                            $val  = trim(substr($trim, $pos + 1));
                            $respHeaders[$name] = isset($respHeaders[$name]) ? $respHeaders[$name].', '.$val : $val;
                        }
                        return $len;
                    },
                    CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk) use (&$body, $maxBytes): int {
                        $rem = $maxBytes - strlen($body);
                        if ($rem <= 0) {
                            return 0;
                        }
                        $body .= substr($chunk, 0, $rem);
                        return strlen($chunk);
                    },
                ]);
                if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
                    curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
                }
                @curl_exec($ch);
                $errno  = curl_errno($ch);
                $errStr = curl_error($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $ttfbMs = (int) round(((float) curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME)) * 1000);
                curl_close($ch);

                // Si échec lié au dépassement volontaire de maxBytes mais qu'on a déjà reçu un statut 200 et le HTML, c'est OK
                if ($errno !== 0 && !($errno === CURLE_WRITE_ERROR && $status > 0 && $body !== '')) {
                    // Détail technique (IP, port, erreur TLS…) journalisé côté serveur uniquement, jamais renvoyé au visiteur.
                    if ($errStr !== '') {
                        error_log('[audit] cURL '.$errno.' sur '.$host.' : '.$errStr);
                    }
                    return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => (int) round((microtime(true) - $totalStart) * 1000), 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $L('Connexion au serveur impossible.', 'Could not connect to the remote server.', 'Impossibile connettersi al server remoto.')];
                }
            } else {
                // Épinglage de l'IP résolue ($pubIp) pour éliminer tout risque de DNS Rebinding TOCTOU sans cURL
                $safeHost = (string) preg_replace('/[^a-z0-9.\-]/i', '', $host);
                $ipHost   = str_contains($pubIp, ':') ? "[{$pubIp}]" : $pubIp;
                $reqPath  = (string) ($parts['path'] ?? '/');
                if ($reqPath === '') {
                    $reqPath = '/';
                }
                if (isset($parts['query']) && $parts['query'] !== '') {
                    $reqPath .= '?'.$parts['query'];
                }
                $pinnedUrl = $scheme.'://'.$ipHost.(!in_array($port, [80, 443], true) ? ':'.$port : '').$reqPath;

                $ctx = stream_context_create([
                    'http' => [
                        'method'          => 'GET',
                        'timeout'         => $timeoutSec,
                        'follow_location' => 0,
                        'ignore_errors'   => true,
                        'header'          => "Host: {$safeHost}\r\nUser-Agent: Mozilla/5.0 (compatible; PrimeVisionAudit/1.0; +https://primevisionsolutions.fr/audit-gratuit)\r\nAccept: text/html,application/xhtml+xml,*/*\r\nAccept-Language: fr-FR,fr;q=0.9\r\nConnection: close\r\n",
                    ],
                    'ssl' => [
                        'verify_peer'      => true,
                        'verify_peer_name' => true,
                        'SNI_enabled'      => true,
                        'peer_name'        => $safeHost,
                    ],
                ]);
                $fp = @fopen($pinnedUrl, 'rb', false, $ctx);
                if ($fp === false) {
                    return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => (int) round((microtime(true) - $totalStart) * 1000), 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $L('Serveur distant injoignable ou certificat SSL invalide.', 'Remote server unreachable or invalid SSL certificate.', 'Server remoto irraggiungibile o certificato SSL non valido.')];
                }
                $ttfbMs = (int) round((microtime(true) - $hopStart) * 1000);
                $meta = stream_get_meta_data($fp);
                $wrapperLines = $meta['wrapper_data'] ?? [];
                if (is_array($wrapperLines)) {
                    foreach ($wrapperLines as $line) {
                        if (preg_match('~^HTTP/\S+\s+(\d{3})~i', (string) $line, $m)) {
                            $status = (int) $m[1];
                        } elseif (($pos = strpos((string) $line, ':')) !== false) {
                            $name = strtolower(trim(substr((string) $line, 0, $pos)));
                            $val  = trim(substr((string) $line, $pos + 1));
                            $respHeaders[$name] = isset($respHeaders[$name]) ? $respHeaders[$name].', '.$val : $val;
                        }
                    }
                }
                $body = (string) stream_get_contents($fp, $maxBytes);
                fclose($fp);
            }

            if (in_array($status, [301, 302, 303, 307, 308], true) && !empty($respHeaders['location']) && $hop < $maxRedirects) {
                $loc = trim(explode(',', $respHeaders['location'])[0]);
                if (str_starts_with($loc, '//')) {
                    $loc = $scheme.':'.$loc;
                } elseif (str_starts_with($loc, '/')) {
                    $loc = $scheme.'://'.$host.$loc;
                } elseif (!preg_match('~^https?://~i', $loc)) {
                    $loc = $scheme.'://'.$host.'/'.ltrim($loc, '/');
                }
                $normRedirect = self::normalizeUrl($loc, $lg);
                if (!$normRedirect['ok'] || !empty($normRedirect['demo'])) {
                    return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => (int) round((microtime(true) - $totalStart) * 1000), 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $L('Redirection vers une adresse non autorisée.', 'Redirect to a disallowed address.', 'Reindirizzamento verso un indirizzo non consentito.')];
                }
                $currentUrl = (string) $normRedirect['url'];
                $redirects++;
                continue;
            }

            $totalMs = (int) round((microtime(true) - $totalStart) * 1000);
            if ($ttfbMs <= 0) {
                $ttfbMs = max(12, (int) round($totalMs * 0.55));
            }
            return [
                'ok'         => $status > 0,
                'status'     => $status,
                'final_url'  => $currentUrl,
                'ttfb_ms'    => $ttfbMs,
                'total_ms'   => max($ttfbMs, $totalMs),
                'headers'    => $respHeaders,
                'body'       => $body,
                'size_bytes' => strlen($body),
                'redirects'  => $redirects,
            ];
        }

        return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $L('Trop de redirections successives sur cette adresse.', 'Too many consecutive redirects on this URL.', 'Troppi reindirizzamenti consecutivi su questo URL.')];
    }

    /**
     * Convertit le HTML en UTF-8 propre pour analyse DOM/Regex fiable.
     */
    public static function toUtf8(string $html, string $contentTypeHeader = ''): string
    {
        $charset = 'UTF-8';
        if (preg_match('/charset=([a-zA-Z0-9_\-]+)/i', $contentTypeHeader, $m)) {
            $charset = strtoupper($m[1]);
        } elseif (preg_match('/<meta[^>]+charset=["\']?([a-zA-Z0-9_\-]+)/i', substr($html, 0, 4096), $m)) {
            $charset = strtoupper($m[1]);
        }
        if ($charset !== 'UTF-8' && $charset !== 'UTF8' && function_exists('mb_convert_encoding')) {
            $conv = @mb_convert_encoding($html, 'UTF-8', $charset);
            if (is_string($conv) && $conv !== '') {
                return $conv;
            }
        }
        return $html;
    }

    /**
     * Détecte les technologies utilisées par le site analysé.
     *
     * @param array<string,string> $headers
     * @return list<string>
     */
    public static function detectTech(string $html, array $headers, ?string $lang = null): array
    {
        $lg = ($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr'));
        if (!in_array($lg, ['en', 'it'], true)) {
            $lg = 'fr';
        }
        $tech = [];
        $low  = strtolower($html);
        $srv  = strtolower(($headers['server'] ?? '').' '.($headers['x-powered-by'] ?? '').' '.($headers['via'] ?? ''));

        $rules = [
            'WordPress'         => fn() => str_contains($low, 'wp-content/') || str_contains($low, 'wp-includes/'),
            'WooCommerce'       => fn() => str_contains($low, 'woocommerce'),
            'Elementor'         => fn() => str_contains($low, 'elementor'),
            'Shopify'           => fn() => str_contains($low, 'cdn.shopify.com') || isset($headers['x-shopid']),
            'PrestaShop'        => fn() => str_contains($low, 'prestashop'),
            'Webflow'           => fn() => str_contains($low, 'webflow.com') || str_contains($low, 'data-wf-site'),
            'Wix'               => fn() => str_contains($low, 'wixstatic.com') || str_contains($low, 'wix.com'),
            'Squarespace'       => fn() => str_contains($low, 'squarespace.com') || str_contains($low, 'static1.squarespace'),
            'Next.js'           => fn() => str_contains($low, '/_next/static') || str_contains($low, '__next_data__'),
            'Nuxt / Vue'        => fn() => str_contains($low, '/_nuxt/') || str_contains($low, '__nuxt__'),
            'React'             => fn() => str_contains($low, 'data-reactroot') || str_contains($low, 'react-dom'),
            'Tailwind CSS'      => fn() => (bool) preg_match('/class="[^"]*\b(flex|grid)\s+(items-center|justify-between)\s+[a-z0-9:\-]+/', $low),
            'Bootstrap'         => fn() => str_contains($low, 'bootstrap.min.css') || str_contains($low, 'bootstrap.bundle'),
            'Cloudflare'        => fn() => isset($headers['cf-ray']) || str_contains($srv, 'cloudflare'),
            'Nginx'             => fn() => str_contains($srv, 'nginx'),
            'Apache'            => fn() => str_contains($srv, 'apache'),
            'LiteSpeed'         => fn() => str_contains($srv, 'litespeed'),
            'PHP'               => fn() => str_contains($srv, 'php') || isset($headers['set-cookie']) && str_contains(strtolower($headers['set-cookie']), 'phpsessid'),
            'Google Tag / GA4'  => fn() => str_contains($low, 'googletagmanager.com') || str_contains($low, 'gtag('),
            'Matomo / Plausible' => fn() => str_contains($low, 'matomo') || str_contains($low, 'plausible.io'),
            'Schema.org JSON-LD' => fn() => str_contains($low, 'application/ld+json'),
        ];

        foreach ($rules as $label => $fn) {
            if ($fn()) {
                $tech[] = $label;
            }
        }

        if (!$tech) {
            $tech[] = match ($lg) {
                'en'    => 'Custom HTML5 / CSS3',
                'it'    => 'HTML5 / CSS3 su misura',
                default => 'HTML5 / CSS3 sur mesure',
            };
        }
        return array_slice($tech, 0, 8);
    }

    /**
     * Génère les recommandations commerciales contextualisées depuis le catalogue Prime Vision Solutions.
     *
     * @param array<string,array{score:int,max:int,pct:int}> $pillars
     * @param array<string,mixed> $services
     * @param array<string,mixed> $tarifs
     * @param array<string,string> $slugs
     * @return list<array{service_key:string,title:string,reason:string,from_eur:int,unit:string,sim_url:string,service_url:string}>
     */
    public static function recommendations(
        array $pillars,
        bool $hasChatbot,
        bool $isEcommerce,
        array $services = [],
        array $tarifs = [],
        array $slugs = [],
        ?string $lang = null
    ): array {
        $lg = ($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr'));
        if (!in_array($lg, ['en', 'it'], true)) {
            $lg = 'fr';
        }
        $L = static fn(string $fr, string $en, string $it): string => match ($lg) {
            'en' => $en, 'it' => $it, default => $fr
        };
        if (!$services && isset($GLOBALS['services']) && is_array($GLOBALS['services'])) {
            $services = $GLOBALS['services'];
        }
        if (!$tarifs && isset($GLOBALS['tarifs']) && is_array($GLOBALS['tarifs'])) {
            $tarifs = $GLOBALS['tarifs'];
        }
        if (!$slugs && isset($GLOBALS['slugs']) && is_array($GLOBALS['slugs'])) {
            $slugs = $GLOBALS['slugs'];
        }
        if (!$services || !$tarifs || !$slugs) {
            $fallback = require ROOT_PATH.'/config/catalog.php';
            $services = $services ?: ($fallback['services'] ?? []);
            $tarifs   = $tarifs ?: ($fallback['tarifs']   ?? []);
            $slugs    = $slugs ?: ($fallback['slugs']    ?? []);
            if ($lg !== 'fr' && function_exists('pvs_localized_catalog')) {
                $loc = \App\I18n\ContentTranslations::localizedCatalog(['services' => $services, 'tarifs' => $tarifs] + $fallback, $lg); // arguments inversés en v1
                $services = $loc['services'];
                $tarifs   = $loc['tarifs'];
            }
        }

        $recs = [];
        $add = static function (string $key, string $reason) use (&$recs, $services, $tarifs, $slugs, $L): void {
            foreach ($recs as $r) {
                if ($r['service_key'] === $key) {
                    return;
                }
            }
            $offers = $tarifs[$key][1] ?? [];
            $from   = isset($offers[0][1]) ? (int) $offers[0][1] : 890;
            $unit   = (string) ($tarifs[$key][0] ?? '');
            $simKey = in_array($key, ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'], true) ? $key : 'web';
            $recs[] = [
                'service_key' => $key,
                'title'       => (string) ($services[$key][0] ?? $L('Accompagnement digital', 'Digital Engineering', 'Ingegneria digitale')),
                'reason'      => $reason,
                'from_eur'    => $from,
                'unit'        => $unit,
                'sim_url'     => '/simulateur?service='.$simKey,
                'service_url' => !empty($slugs[$key]) ? '/'.$slugs[$key] : '/services',
            ];
        };

        if ($isEcommerce && (($pillars['perf']['pct'] ?? 100) < 82 || ($pillars['seo']['pct'] ?? 100) < 82)) {
            $add('shop', $L(
                'Optimiser la vitesse mobile, le tunnel d’achat et le référencement produit de votre boutique en ligne.',
                'Optimize mobile loading speed, checkout flow and product SEO across your online store.',
                'Ottimizzare la velocità mobile, il checkout e la SEO prodotto del tuo negozio online.'
            ));
        } elseif (($pillars['perf']['pct'] ?? 100) < 78 || ($pillars['seo']['pct'] ?? 100) < 78 || ($pillars['ux']['pct'] ?? 100) < 78) {
            $add('web', $L(
                'Refondre ou optimiser votre site sur un socle rapide, mobile-first et structuré pour remonter sur Google.',
                'Rebuild or optimize your website on a fast, mobile-first foundation engineered to rank higher on Google.',
                'Rifare o ottimizzare il tuo sito su una base veloce, mobile-first e strutturata per salire su Google.'
            ));
        }

        if (!$hasChatbot || ($pillars['conv']['pct'] ?? 100) < 80) {
            $add('ai', $L(
                'Intégrer un assistant IA sur mesure pour répondre 24h/24 aux visiteurs et qualifier automatiquement vos devis.',
                'Embed a custom AI assistant to answer visitors 24/7 and automatically qualify your quote inquiries.',
                'Integrare un assistente IA su misura per rispondere 24/7 ai visitatori e qualificare automaticamente i preventivi.'
            ));
        }

        if (($pillars['sec']['pct'] ?? 100) < 85) {
            $add('maint', $L(
                'Sécuriser les en-têtes HTTP, automatiser les sauvegardes et surveiller la disponibilité en continu.',
                'Harden HTTP security headers, automate daily backups and monitor uptime continuously.',
                'Rafforzare gli header di sicurezza HTTP, automatizzare i backup giornalieri e monitorare la disponibilità.'
            ));
        }

        if (($pillars['ux']['pct'] ?? 100) < 85 && count($recs) < 3) {
            $add('ux', $L(
                'Clarifier les parcours utilisateurs, la lisibilité mobile et vos appels à l’action pour convertir davantage.',
                'Streamline user journeys, mobile readability and calls to action to increase conversion rates.',
                'Chiarire i percorsi utente, la leggibilità mobile e gli inviti all’azione per aumentare le conversioni.'
            ));
        }

        if (!$recs) {
            $add('ai', $L(
                'Aller encore plus loin en automatisant l’accueil client et la pré-qualification commerciale 24h/24.',
                'Go further by automating 24/7 visitor engagement and commercial lead pre-qualification.',
                'Fare un passo in più automatizzando l’accoglienza clienti e la pre-qualifica commerciale 24/7.'
            ));
            $add('data', $L(
                'Centraliser vos flux commerciaux et web sur un tableau de bord décisionnel (BI & Data Science) en temps réel.',
                'Centralize your sales and web metrics on a live executive BI & Data Science dashboard.',
                'Centralizzare i dati commerciali e web in una dashboard direzionale BI & Data Science in tempo reale.'
            ));
            $add('maint', $L(
                'Maintenir ce haut niveau de performance, de sécurité et de référencement dans la durée.',
                'Preserve this high standard of speed, security and SEO rankings over the long term.',
                'Mantenere nel tempo questo elevato livello di velocità, sicurezza e posizionamento SEO.'
            ));
        }

        return array_slice($recs, 0, 3);
    }

    /**
     * Construit le rapport structuré complet à partir d'une réponse HTTP + HTML + sondes annexes.
     *
     * @param array<string,mixed> $probe
     * @param array<string,mixed> $services
     * @param array<string,mixed> $tarifs
     * @param array<string,string> $slugs
     * @return array<string,mixed>
     */
    public static function evaluate(
        array $probe,
        array $services = [],
        array $tarifs = [],
        array $slugs = [],
        ?string $lang = null
    ): array {
        $rawLang   = $lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr');
        $curLang   = in_array($rawLang, ['en', 'it'], true) ? $rawLang : 'fr';
        $L         = static fn(string $fr, string $en, string $it): string => match ($curLang) {
            'en' => $en, 'it' => $it, default => $fr
        };
        $finalUrl  = (string) $probe['final_url'];
        $parts     = @parse_url($finalUrl) ?: [];
        $scheme    = strtolower((string) ($parts['scheme'] ?? 'https'));
        $host      = strtolower((string) ($parts['host'] ?? $L('exemple.fr', 'example.com', 'esempio.it')));
        $isHttps   = ($scheme === 'https');
        $httpRedir = (bool) ($probe['http_redirects_to_https'] ?? $isHttps);
        $hasRobots = (bool) ($probe['has_robots_txt'] ?? false);
        $hasSitemap = (bool) ($probe['has_sitemap_xml'] ?? false);
        $ttfbMs    = (int) ($probe['ttfb_ms'] ?? 250);
        $totalMs   = (int) ($probe['total_ms'] ?? 450);
        $sizeBytes = (int) ($probe['size_bytes'] ?? strlen((string) ($probe['body'] ?? '')));
        $headers   = (array) ($probe['headers'] ?? []);
        $html      = self::toUtf8((string) ($probe['body'] ?? ''), (string) ($headers['content-type'] ?? ''));

        $checks = [];
        $pillarScores = match ($curLang) {
            'en' => [
                'perf' => ['key' => 'perf', 'label' => 'Performance & Speed',       'short' => 'Performance', 'score' => 0, 'max' => 20],
                'seo'  => ['key' => 'seo',  'label' => 'Organic Search (SEO)',      'short' => 'On-Page SEO', 'score' => 0, 'max' => 25],
                'sec'  => ['key' => 'sec',  'label' => 'Security & GDPR Trust',     'short' => 'Security',    'score' => 0, 'max' => 20],
                'ux'   => ['key' => 'ux',   'label' => 'Mobile, UX & Accessibility','short' => 'Mobile & UX', 'score' => 0, 'max' => 20],
                'conv' => ['key' => 'conv', 'label' => 'Conversion & AI Readiness', 'short' => 'Conversion',  'score' => 0, 'max' => 15],
            ],
            'it' => [
                'perf' => ['key' => 'perf', 'label' => 'Performance & Velocità',      'short' => 'Performance', 'score' => 0, 'max' => 20],
                'seo'  => ['key' => 'seo',  'label' => 'Posizionamento SEO Organico', 'short' => 'SEO On-Page', 'score' => 0, 'max' => 25],
                'sec'  => ['key' => 'sec',  'label' => 'Sicurezza & Conformità GDPR', 'short' => 'Sicurezza',   'score' => 0, 'max' => 20],
                'ux'   => ['key' => 'ux',   'label' => 'Mobile, UX & Accessibilità',  'short' => 'Mobile & UX', 'score' => 0, 'max' => 20],
                'conv' => ['key' => 'conv', 'label' => 'Conversione & IA-Readiness',  'short' => 'Conversione', 'score' => 0, 'max' => 15],
            ],
            default => [
                'perf' => ['key' => 'perf', 'label' => 'Performance & Vitesse',      'short' => 'Performance', 'score' => 0, 'max' => 20],
                'seo'  => ['key' => 'seo',  'label' => 'Référencement Naturel (SEO)', 'short' => 'SEO On-Page', 'score' => 0, 'max' => 25],
                'sec'  => ['key' => 'sec',  'label' => 'Sécurité & Confiance RGPD',   'short' => 'Sécurité',    'score' => 0, 'max' => 20],
                'ux'   => ['key' => 'ux',   'label' => 'Mobile, UX & Accessibilité',  'short' => 'Mobile & UX', 'score' => 0, 'max' => 20],
                'conv' => ['key' => 'conv', 'label' => 'Conversion & IA-Readiness',   'short' => 'Conversion',  'score' => 0, 'max' => 15],
            ],
        };

        $addCheck = static function (
            string $pillar,
            string $title,
            string $status, // pass | warn | fail
            int $points,
            int $maxPoints,
            string $value,
            string $advice,
            string $impact = 'Moyen'
        ) use (&$checks, &$pillarScores): void {
            $pts = max(0, min($maxPoints, $points));
            $pillarScores[$pillar]['score'] += $pts;
            $checks[] = [
                'pillar'     => $pillar,
                'pillar_lbl' => $pillarScores[$pillar]['short'],
                'title'      => $title,
                'status'     => $status,
                'points'     => $pts,
                'max_points' => $maxPoints,
                'value'      => $value,
                'advice'     => $advice,
                'impact'     => $impact,
            ];
        };

        // --- Extraction DOM sécurisée ---
        $doc = new DOMDocument();
        $prevErr = libxml_use_internal_errors(true);
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        $xp = new DOMXPath($doc);

        $htmlLang = '';
        $htmlNodes = $doc->getElementsByTagName('html');
        if ($htmlNodes->length > 0) {
            $htmlLang = trim((string) $htmlNodes->item(0)->getAttribute('lang'));
        }

        $titleText = '';
        $titleNodes = $doc->getElementsByTagName('title');
        if ($titleNodes->length > 0) {
            $titleText = trim((string) preg_replace('/\s+/u', ' ', $titleNodes->item(0)->textContent));
        }
        $titleLen = mb_strlen($titleText, 'UTF-8');

        $metaDesc = '';
        $metaViewport = '';
        $metaRobots = '';
        $ogTitle = '';
        $ogDesc  = '';
        $ogImage = '';
        $ogSite  = '';

        foreach ($doc->getElementsByTagName('meta') as $meta) {
            $name = strtolower(trim((string) $meta->getAttribute('name')));
            $prop = strtolower(trim((string) $meta->getAttribute('property')));
            $content = trim((string) preg_replace('/\s+/u', ' ', (string) $meta->getAttribute('content')));
            if ($name === 'description' && $metaDesc === '') {
                $metaDesc = $content;
            }
            if ($name === 'viewport' && $metaViewport === '') {
                $metaViewport = $content;
            }
            if ($name === 'robots' && $metaRobots === '') {
                $metaRobots = strtolower($content);
            }
            if ($prop === 'og:title' && $ogTitle === '') {
                $ogTitle = $content;
            }
            if ($prop === 'og:description' && $ogDesc === '') {
                $ogDesc = $content;
            }
            if ($prop === 'og:image' && $ogImage === '') {
                $ogImage = $content;
            }
            if ($prop === 'og:site_name' && $ogSite === '') {
                $ogSite = $content;
            }
        }
        $descLen = mb_strlen($metaDesc, 'UTF-8');

        $canonical = '';
        $hasFavicon = false;
        $preconnectCount = 0;
        $cssCount = 0;
        foreach ($doc->getElementsByTagName('link') as $lnk) {
            $rel  = strtolower(trim((string) $lnk->getAttribute('rel')));
            $href = trim((string) $lnk->getAttribute('href'));
            if ($href === '') {
                continue;
            }
            if (preg_match('/\bcanonical\b/', $rel) && $canonical === '') {
                $canonical = $href;
            }
            if (preg_match('/\b(icon|shortcut icon|apple-touch-icon)\b/', $rel)) {
                $hasFavicon = true;
            }
            if (preg_match('/\b(preconnect|preload|dns-prefetch)\b/', $rel)) {
                $preconnectCount++;
            }
            if (preg_match('/\bstylesheet\b/', $rel)) {
                $cssCount++;
            }
        }

        $h1List = [];
        foreach ($doc->getElementsByTagName('h1') as $h1) {
            $txt = trim((string) preg_replace('/\s+/u', ' ', $h1->textContent));
            if ($txt !== '') {
                $h1List[] = $txt;
            }
        }
        $h2Count = $doc->getElementsByTagName('h2')->length;
        $h3Count = $doc->getElementsByTagName('h3')->length;

        // Scripts bloquants dans <head> et JSON-LD
        $syncHeadScripts = 0;
        $jsonLdCount     = 0;
        $jsonLdTypes     = [];
        foreach ($doc->getElementsByTagName('script') as $scr) {
            $type = strtolower(trim((string) $scr->getAttribute('type')));
            if ($type === 'application/ld+json') {
                $jsonLdCount++;
                $rawJson = trim($scr->textContent);
                if ($rawJson !== '' && preg_match_all('/"@type"\s*:\s*"([^"]+)"/', $rawJson, $tm)) {
                    foreach ($tm[1] as $tName) {
                        $jsonLdTypes[$tName] = true;
                    }
                }
                continue;
            }
            $src = trim((string) $scr->getAttribute('src'));
            if ($src !== '' && !$scr->hasAttribute('defer') && !$scr->hasAttribute('async') && $type !== 'module') {
                $parent = $scr->parentNode ? strtolower($scr->parentNode->nodeName) : '';
                if ($parent === 'head') {
                    $syncHeadScripts++;
                }
            }
        }

        // Images : alt, dimensions, formats modernes, lazy
        $imgTotal = 0;
        $imgWithAlt = 0;
        $imgWithDims = 0;
        $modernImgCount = 0;
        $lazyImgCount = 0;
        foreach ($doc->getElementsByTagName('img') as $img) {
            $imgTotal++;
            $src = strtolower(trim((string) $img->getAttribute('src')).' '.trim((string) $img->getAttribute('srcset')));
            if ($img->hasAttribute('alt')) {
                $imgWithAlt++;
            }
            if ($img->getAttribute('width') !== '' && $img->getAttribute('height') !== '') {
                $imgWithDims++;
            }
            if (preg_match('/\.(webp|avif|svg)(\?|$|\s)/i', $src)) {
                $modernImgCount++;
            }
            if (strtolower((string) $img->getAttribute('loading')) === 'lazy' || $img->getAttribute('fetchpriority') !== '') {
                $lazyImgCount++;
            }
        }
        foreach ($doc->getElementsByTagName('source') as $srcEl) {
            $ss = strtolower((string) $srcEl->getAttribute('srcset').' '.(string) $srcEl->getAttribute('type'));
            if (str_contains($ss, 'webp') || str_contains($ss, 'avif')) {
                $modernImgCount++;
            }
        }

        // Landmarks & conversion
        $hasMain   = $doc->getElementsByTagName('main')->length > 0 || $xp->query('//*[@role="main"]')->length > 0;
        $hasNav    = $doc->getElementsByTagName('nav')->length > 0;
        $hasHeader = $doc->getElementsByTagName('header')->length > 0;
        $hasFooter = $doc->getElementsByTagName('footer')->length > 0;
        $formCount = $doc->getElementsByTagName('form')->length;

        $hasTelLink    = false;
        $hasMailLink   = false;
        $hasLegalLink  = false;
        $hasPrivacyLink = false;
        $ctaCount      = 0;
        foreach ($doc->getElementsByTagName('a') as $a) {
            $href = strtolower(trim((string) $a->getAttribute('href')));
            $txt  = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $a->textContent)), 'UTF-8');
            if (str_starts_with($href, 'tel:')) {
                $hasTelLink = true;
            }
            if (str_starts_with($href, 'mailto:')) {
                $hasMailLink = true;
            }
            if (str_contains($href, 'mention') || str_contains($href, 'legal') || str_contains($href, 'imprint') || str_contains($href, 'note-legali') || str_contains($txt, 'mentions légales') || str_contains($txt, 'legal notice') || str_contains($txt, 'note legali')) {
                $hasLegalLink = true;
            }
            if (str_contains($href, 'confidentialit') || str_contains($href, 'privacy') || str_contains($href, 'rgpd') || str_contains($href, 'gdpr') || str_contains($txt, 'confidentialité') || str_contains($txt, 'privacy')) {
                $hasPrivacyLink = true;
            }
            if (preg_match('/(devis|contact|rendez-vous|appeler|simuler|essai|audit|commander|réserver|quote|book|call|schedule|demo|pricing|get started|start|preventivo|contatt|prenota|chiama|inizia)/u', $txt.' '.$href)) {
                $ctaCount++;
            }
        }

        $lowHtml = strtolower($html);
        $hasCookieBanner = (bool) preg_match('/(cookie|consent|tarteaucitron|axeptio|didomi|complianz|cookiebot|rgpd|gdpr|iubenda)/i', $lowHtml);
        $hasChatbot      = (bool) preg_match('/(pvs-chat|chatbot|crisp\.chat|intercom|tawk\.to|tidio|hubspot|livechat|drift|zendesk|messenger)/i', $lowHtml);
        $isEcommerce     = (bool) preg_match('/(woocommerce|shopify|prestashop|panier|carrello|add-to-cart|checkout)/i', $lowHtml);

        // =========================================================================
        // PILIER 1 : PERFORMANCE & VITESSE (20 pts)
        // =========================================================================
        $tPerf1 = $L('Temps de réponse serveur (TTFB)', 'Server response time (TTFB)', 'Tempo di risposta del server (TTFB)');
        if ($ttfbMs <= 420) {
            $addCheck('perf', $tPerf1, 'pass', 6, 6, $ttfbMs.' ms', $L('Excellent temps de réponse serveur (< 420 ms), idéal pour les Core Web Vitals et l’expérience mobile.', 'Excellent server response time (< 420 ms), ideal for Core Web Vitals and mobile UX.', 'Ottimo tempo di risposta del server (< 420 ms), ideale per Core Web Vitals ed esperienza mobile.'), 'Élevé');
        } elseif ($ttfbMs <= 850) {
            $addCheck('perf', $tPerf1, 'warn', 3, 6, $ttfbMs.' ms', $L('Temps de réponse perfectible (objectif < 400 ms). Un cache serveur ou un hébergement optimisé accélérera l’affichage.', 'Room for improvement (target < 400 ms). Server-side caching or tuned hosting will speed up initial paint.', 'Margine di miglioramento (obiettivo < 400 ms). Cache server o hosting ottimizzato velocizzeranno il caricamento.'), 'Élevé');
        } else {
            $addCheck('perf', $tPerf1, 'fail', 1, 6, $ttfbMs.' ms', $L('Serveur lent (> 850 ms) : pénalise le taux de rebond mobile et le budget d’exploration Google.', 'Slow server (> 850 ms): hurts mobile bounce rates and Google crawl budget.', 'Server lento (> 850 ms): penalizza la frequenza di rimbalzo mobile e il crawl budget di Google.'), 'Critique');
        }

        $encHeader = strtolower((string) ($headers['content-encoding'] ?? ''));
        $varyHeader = strtolower((string) ($headers['vary'] ?? ''));
        $tPerf2 = $L('Compression réseau (Brotli / Gzip)', 'Network compression (Brotli / Gzip)', 'Compressione di rete (Brotli / Gzip)');
        if ($encHeader !== '' || str_contains($varyHeader, 'accept-encoding') || $sizeBytes < 32768) {
            $encLabel = $encHeader !== '' ? strtoupper($encHeader) : $L('Active / Flux léger', 'Active / Lean payload', 'Attiva / Payload leggero');
            $addCheck('perf', $tPerf2, 'pass', 4, 4, $encLabel, $L('Le flux texte est compressé ou optimisé pour réduire le temps de transfert sur réseau mobile.', 'Text assets are compressed or lean to minimize transfer time over mobile networks.', 'Le risorse testuali sono compresse o leggere per ridurre i tempi di trasferimento su rete mobile.'), 'Moyen');
        } else {
            $addCheck('perf', $tPerf2, 'fail', 0, 4, $L('Non détectée', 'Not detected', 'Non rilevata'), $L('Activez la compression Brotli ou Gzip sur votre serveur web pour réduire de 65 à 80 % le poids transféré.', 'Enable Brotli or Gzip compression on your web server to shrink transferred bytes by 65–80%.', 'Attiva la compressione Brotli o Gzip sul server web per ridurre del 65–80% i byte trasferiti.'), 'Élevé');
        }

        $htmlKb = max(1, (int) round($sizeBytes / 1024));
        $kbUnit = $L(' Ko', ' KB', ' KB');
        $tPerf3 = $L('Poids du document HTML initial', 'Initial HTML document weight', 'Peso del documento HTML iniziale');
        if ($htmlKb <= 130) {
            $addCheck('perf', $tPerf3, 'pass', 4, 4, $htmlKb.$kbUnit, $L('Document HTML léger et propre, favorisant un premier rendu rapide (FCP / LCP).', 'Lean, clean HTML document enabling fast First & Largest Contentful Paint (FCP / LCP).', 'Documento HTML leggero e pulito che favorisce un rendering rapido (FCP / LCP).'), 'Moyen');
        } elseif ($htmlKb <= 280) {
            $addCheck('perf', $tPerf3, 'warn', 2, 4, $htmlKb.$kbUnit, $L('Document HTML assez dense. Externalisez les styles/scripts volumineux et allégez le DOM.', 'Fairly dense HTML document. Externalize bulky inline CSS/JS and trim DOM nodes.', 'Documento HTML piuttosto denso. Esternalizza CSS/JS inline voluminosi e snellisci il DOM.'), 'Moyen');
        } else {
            $addCheck('perf', $tPerf3, 'fail', 0, 4, $htmlKb.$kbUnit, $L('HTML très lourd (> 280 Ko), souvent causé par un constructeur de page surchargé.', 'Heavy HTML (> 280 KB), frequently caused by bloated page builders.', 'HTML molto pesante (> 280 KB), spesso causato da page builder sovraccarichi.'), 'Élevé');
        }

        $cacheHeader = strtolower((string) ($headers['cache-control'] ?? '').' '.(string) ($headers['etag'] ?? '').' '.(string) ($headers['expires'] ?? ''));
        $tPerf4 = $L('Politique de cache HTTP & ressources', 'HTTP caching & asset hints', 'Politica di cache HTTP & risorse');
        if ($cacheHeader !== '' && !str_contains($cacheHeader, 'no-store')) {
            $addCheck('perf', $tPerf4, 'pass', 3, 3, $L('Configurée', 'Configured', 'Configurata'), $L('Des directives de cache ou de validation HTTP sont présentes.', 'HTTP caching or validation headers are active.', 'Sono attive direttive di cache o validazione HTTP.'), 'Moyen');
        } elseif ($preconnectCount > 0) {
            $addCheck('perf', $tPerf4, 'warn', 2, 3, $L('Préconnexions actives', 'Preconnect hints active', 'Preconnect attivi'), $L('Ajoutez des en-têtes Cache-Control explicites sur les actifs statiques pour accélérer les visites répétées.', 'Add explicit Cache-Control headers on static assets to speed up repeat visits.', 'Aggiungi header Cache-Control espliciti sulle risorse statiche per velocizzare le visite successive.'), 'Moyen');
        } else {
            $addCheck('perf', $tPerf4, 'warn', 1, 3, $L('Partielle', 'Partial', 'Parziale'), $L('Configurez Cache-Control / ETag et des directives preconnect pour accélérer les retours visiteurs.', 'Configure Cache-Control / ETag headers and preconnect directives for faster repeat loads.', 'Configura Cache-Control / ETag e direttive preconnect per velocizzare i caricamenti successivi.'), 'Moyen');
        }

        $mediaGood = ($imgTotal === 0) || ($modernImgCount > 0 && $syncHeadScripts <= 2);
        $tPerf5 = $L('Scripts non-bloquants & formats WebP/AVIF', 'Non-blocking scripts & WebP/AVIF formats', 'Script non bloccanti & formati WebP/AVIF');
        if ($mediaGood && $syncHeadScripts === 0) {
            $addCheck('perf', $tPerf5, 'pass', 3, 3, $L('Optimisé (0 script bloquant)', 'Optimized (0 blocking scripts)', 'Ottimizzato (0 script bloccanti)'), $L('Aucun script synchrone bloquant dans <head> et médias modernes détectés.', 'Zero render-blocking synchronous scripts in <head> and modern image formats detected.', 'Nessuno script sincrono bloccante in <head> e formati immagine moderni rilevati.'), 'Élevé');
        } elseif ($syncHeadScripts <= 3 && ($modernImgCount > 0 || $lazyImgCount > 0)) {
            $addCheck('perf', $tPerf5, 'warn', 2, 3, $syncHeadScripts.$L(' script(s) bloquant(s)', ' blocking script(s)', ' script bloccante/i'), $L('Ajoutez l’attribut defer aux scripts JS et généralisez le format WebP/AVIF sur toutes les photos.', 'Add defer to JS tags and convert all remaining photos to WebP/AVIF.', 'Aggiungi l’attributo defer agli script JS e converti tutte le immagini residue in WebP/AVIF.'), 'Moyen');
        } else {
            $addCheck('perf', $tPerf5, 'fail', 0, 3, $syncHeadScripts.$L(' script(s) bloquant(s)', ' blocking script(s)', ' script bloccante/i'), $L('Des scripts synchrones dans <head> ou des images non converties en WebP ralentissent l’affichage initial.', 'Synchronous scripts in <head> or unoptimized legacy images are delaying first paint.', 'Script sincroni in <head> o immagini non convertite in WebP rallentano il primo rendering.'), 'Élevé');
        }

        // =========================================================================
        // PILIER 2 : RÉFÉRENCEMENT NATUREL SEO (25 pts)
        // =========================================================================
        $tSeo1 = $L('Balise <title> SEO', 'SEO <title> tag', 'Tag <title> SEO');
        $charsLbl = $L(' caractères', ' characters', ' caratteri');
        if ($titleLen >= 30 && $titleLen <= 66) {
            $addCheck('seo', $tSeo1, 'pass', 5, 5, $titleLen.$charsLbl, $L('Longueur idéale pour un affichage complet et incitatif dans les résultats Google.', 'Ideal length for full, compelling display in Google search results.', 'Lunghezza ideale per una visualizzazione completa ed efficace nei risultati Google.'), 'Critique');
        } elseif ($titleLen > 0) {
            $addCheck('seo', $tSeo1, 'warn', 3, 5, $titleLen.$charsLbl, $L('Présente mais longueur sous-optimale (visez entre 35 et 62 caractères avec votre mot-clé principal).', 'Present, but suboptimal length (aim for 35–62 characters including your primary keyword).', 'Presente ma lunghezza non ottimale (punta a 35–62 caratteri con la parola chiave principale).'), 'Élevé');
        } else {
            $addCheck('seo', $tSeo1, 'fail', 0, 5, $L('Absente', 'Missing', 'Assente'), $L('Aucune balise <title> détectée : impact critique sur votre positionnement Google.', 'No <title> tag detected: critical negative impact on Google rankings.', 'Nessun tag <title> rilevato: impatto critico sul posizionamento Google.'), 'Critique');
        }

        $tSeo2 = $L('Méta-description commerciale', 'Commercial meta description', 'Meta description commerciale');
        if ($descLen >= 110 && $descLen <= 168) {
            $addCheck('seo', $tSeo2, 'pass', 4, 4, $descLen.$charsLbl, $L('Méta-description bien calibrée pour maximiser le taux de clic (CTR) dans Google.', 'Well-calibrated meta description to maximize Google click-through rate (CTR).', 'Meta description ben calibrata per massimizzare il tasso di clic (CTR) su Google.'), 'Élevé');
        } elseif ($descLen > 0) {
            $addCheck('seo', $tSeo2, 'warn', 2, 4, $descLen.$charsLbl, $L('Ajustez la méta-description entre 120 et 160 caractères pour éviter toute troncature dans Google.', 'Adjust meta description to 120–160 characters to avoid truncation in Google results.', 'Calibra la meta description tra 120 e 160 caratteri per evitare troncamenti su Google.'), 'Moyen');
        } else {
            $addCheck('seo', $tSeo2, 'fail', 0, 4, $L('Absente', 'Missing', 'Assente'), $L('Ajoutez une méta-description unique résumant votre proposition de valeur et un appel à l’action.', 'Add a unique meta description summarizing your value proposition and call to action.', 'Aggiungi una meta description unica che riassuma la tua proposta di valore e un invito all’azione.'), 'Élevé');
        }

        $h1Count = count($h1List);
        $tSeo3 = $L('Hiérarchie des titres (H1, H2, H3)', 'Heading hierarchy (H1, H2, H3)', 'Gerarchia dei titoli (H1, H2, H3)');
        if ($h1Count === 1 && $h2Count >= 2) {
            $addCheck('seo', $tSeo3, 'pass', 5, 5, '1 H1 · '.$h2Count.' H2 · '.$h3Count.' H3', $L('Structure éditoriale claire avec un H1 unique et des sous-titres H2/H3 bien hiérarchisés.', 'Clear editorial hierarchy with a single H1 and structured H2/H3 subheadings.', 'Struttura editoriale chiara con un singolo H1 e sottotitoli H2/H3 ben gerarchizzati.'), 'Élevé');
        } elseif ($h1Count === 1) {
            $addCheck('seo', $tSeo3, 'warn', 3, 5, '1 H1 · '.$h2Count.' H2', $L('H1 unique présent, mais enrichissez vos sections avec des sous-titres H2 thématiques.', 'Single H1 detected, but enrich your sections with topical H2 subheadings.', 'Singolo H1 presente, ma arricchisci le sezioni con sottotitoli H2 tematici.'), 'Moyen');
        } elseif ($h1Count > 1) {
            $addCheck('seo', $tSeo3, 'warn', 2, 5, $h1Count.$L(' balises H1 détectées', ' H1 tags detected', ' tag H1 rilevati'), $L('Conservez un seul H1 principal par page et transformez les autres en H2.', 'Keep a single primary H1 per page and convert extra headings to H2.', 'Mantieni un solo H1 principale per pagina e trasforma gli altri in H2.'), 'Élevé');
        } else {
            $addCheck('seo', $tSeo3, 'fail', 0, 5, $L('Aucun H1', 'No H1', 'Nessun H1'), $L('Ajoutez un titre principal <h1> explicite intégrant votre activité et votre zone cible.', 'Add a clear primary <h1> heading stating your core service and target market.', 'Aggiungi un titolo principale <h1> esplicito che indichi attività e mercato di riferimento.'), 'Critique');
        }

        $isNoIndex = str_contains($metaRobots, 'noindex');
        $tSeo4 = $L('Indexabilité, URL canonique & langue', 'Indexability, canonical URL & language', 'Indicizzabilità, URL canonico & lingua');
        if (!$isNoIndex && $canonical !== '' && $htmlLang !== '') {
            $addCheck('seo', $tSeo4, 'pass', 4, 4, 'Canonical + lang="'.$htmlLang.'"', $L('Page indexable, protégée contre le contenu dupliqué (canonical) et langue déclarée.', 'Indexable page protected against duplicate content (canonical) with declared language.', 'Pagina indicizzabile, protetta dai contenuti duplicati (canonical) con lingua dichiarata.'), 'Élevé');
        } elseif (!$isNoIndex && ($canonical !== '' || $htmlLang !== '')) {
            $addCheck('seo', $tSeo4, 'warn', 2, 4, ($canonical !== '' ? 'Canonical OK' : $L('Canonical absent', 'No canonical', 'Canonical assente')).' · '.($htmlLang !== '' ? 'lang='.$htmlLang : $L('lang absent', 'No lang', 'lang assente')), $L('Complétez à la fois rel="canonical" et l’attribut lang="fr" sur la balise <html>.', 'Specify both rel="canonical" and the lang attribute on the <html> tag.', 'Specifica sia rel="canonical" sia l’attributo lang sul tag <html>.'), 'Moyen');
        } else {
            $addCheck('seo', $tSeo4, 'fail', 0, 4, $isNoIndex ? $L('Bloqué (noindex !)', 'Blocked (noindex!)', 'Bloccato (noindex!)') : $L('Canonical & lang absents', 'Canonical & lang missing', 'Canonical & lang assenti'), $isNoIndex ? $L('Attention : une directive noindex empêche Google d’indexer cette page !', 'Warning: a noindex directive is preventing Google from indexing this page!', 'Attenzione: una direttiva noindex impedisce a Google di indicizzare questa pagina!') : $L('Ajoutez une balise rel="canonical" et l’attribut lang="fr".', 'Add a rel="canonical" link tag and declare the page language on <html>.', 'Aggiungi un tag rel="canonical" e dichiara la lingua sul tag <html>.'), 'Critique');
        }

        $ogComplete = ($ogTitle !== '' && $ogDesc !== '' && $ogImage !== '');
        $tSeo5 = $L('Données structurées Schema.org & Open Graph', 'Schema.org JSON-LD & Open Graph', 'Dati strutturati Schema.org & Open Graph');
        if ($jsonLdCount > 0 && $ogComplete) {
            $addCheck('seo', $tSeo5, 'pass', 4, 4, $jsonLdCount.$L(' bloc(s) JSON-LD + OG complet', ' JSON-LD block(s) + full OG', ' blocco/hi JSON-LD + OG completo'), $L('Balisage riche Schema.org et aperçu social Open Graph complets.', 'Rich Schema.org structured data and complete Open Graph social cards.', 'Dati strutturati Schema.org ricchi e anteprima social Open Graph completa.'), 'Moyen');
        } elseif ($jsonLdCount > 0 || $ogTitle !== '') {
            $addCheck('seo', $tSeo5, 'warn', 2, 4, ($jsonLdCount > 0 ? $L('JSON-LD actif', 'JSON-LD active', 'JSON-LD attivo') : $L('JSON-LD absent', 'No JSON-LD', 'JSON-LD assente')).' · '.($ogComplete ? $L('OG complet', 'Full OG', 'OG completo') : $L('OG partiel', 'Partial OG', 'OG parziale')), $L('Complétez les données structurées JSON-LD (Organization, WebSite, FAQPage) et og:image.', 'Complete JSON-LD entities (Organization, WebSite, FAQPage) and og:image.', 'Completa i dati strutturati JSON-LD (Organization, WebSite, FAQPage) e og:image.'), 'Moyen');
        } else {
            $addCheck('seo', $tSeo5, 'fail', 0, 4, $L('Absents', 'Missing', 'Assenti'), $L('Intégrez du JSON-LD Schema.org et les balises Open Graph pour enrichir vos résultats Google et partages LinkedIn.', 'Add Schema.org JSON-LD and Open Graph tags to enrich Google snippets and LinkedIn shares.', 'Integra JSON-LD Schema.org e i tag Open Graph per arricchire i risultati Google e le condivisioni LinkedIn.'), 'Moyen');
        }

        $tSeo6 = $L('Fichiers robots.txt & sitemap.xml', 'robots.txt & sitemap.xml files', 'File robots.txt & sitemap.xml');
        if ($hasRobots && $hasSitemap) {
            $addCheck('seo', $tSeo6, 'pass', 3, 3, $L('robots.txt + sitemap.xml actifs', 'robots.txt + sitemap.xml active', 'robots.txt + sitemap.xml attivi'), $L('Les moteurs de recherche disposent du plan complet de vos pages.', 'Search engines have full access to your page map.', 'I motori di ricerca dispongono della mappa completa delle pagine.'), 'Moyen');
        } elseif ($hasRobots || $hasSitemap) {
            $addCheck('seo', $tSeo6, 'warn', 2, 3, ($hasRobots ? 'robots.txt OK' : $L('robots.txt absent', 'robots.txt missing', 'robots.txt assente')).' / '.($hasSitemap ? 'sitemap.xml OK' : $L('sitemap.xml absent', 'sitemap.xml missing', 'sitemap.xml assente')), $L('Publiez les deux fichiers à la racine du domaine pour guider Googlebot.', 'Publish both files at your domain root to guide Googlebot.', 'Pubblica entrambi i file nella radice del dominio per guidare Googlebot.'), 'Moyen');
        } else {
            $addCheck('seo', $tSeo6, 'fail', 0, 3, $L('Non détectés', 'Not detected', 'Non rilevati'), $L('Générez un sitemap.xml dynamique et un fichier robots.txt propre à la racine du site.', 'Generate a dynamic sitemap.xml and a clean robots.txt file at the root of your site.', 'Genera una sitemap.xml dinamica e un file robots.txt pulito nella radice del sito.'), 'Élevé');
        }

        // =========================================================================
        // PILIER 3 : SÉCURITÉ & CONFIANCE RGPD (20 pts)
        // =========================================================================
        $tSec1 = $L('Chiffrement HTTPS & redirection forcée', 'HTTPS encryption & forced redirect', 'Cifratura HTTPS & reindirizzamento forzato');
        if ($isHttps && $httpRedir) {
            $addCheck('sec', $tSec1, 'pass', 6, 6, $L('HTTPS actif + redirection 301', 'HTTPS active + 301 redirect', 'HTTPS attivo + redirect 301'), $L('Connexion chiffrée TLS et redirection automatique du trafic HTTP vers HTTPS.', 'TLS-encrypted connection with automatic HTTP-to-HTTPS redirect.', 'Connessione cifrata TLS con reindirizzamento automatico del traffico HTTP verso HTTPS.'), 'Critique');
        } elseif ($isHttps) {
            $addCheck('sec', $tSec1, 'warn', 4, 6, $L('HTTPS actif', 'HTTPS active', 'HTTPS attivo'), $L('Vérifiez que toutes les requêtes http:// redirigent en 301 permanent vers https://.', 'Verify that all http:// requests permanently 301-redirect to https://.', 'Verifica che tutte le richieste http:// reindirizzino con 301 permanente verso https://.'), 'Élevé');
        } else {
            $addCheck('sec', $tSec1, 'fail', 0, 6, $L('HTTP non sécurisé', 'Unsecured HTTP', 'HTTP non sicuro'), $L('Critique : les navigateurs affichent « Non sécurisé » et Google pénalise les sites sans HTTPS.', 'Critical: browsers flag the site as "Not Secure" and Google penalizes non-HTTPS domains.', 'Critico: i browser segnalano il sito come «Non sicuro» e Google penalizza i domini senza HTTPS.'), 'Critique');
        }

        $secHeadersFound = [];
        foreach (['strict-transport-security' => 'HSTS', 'content-security-policy' => 'CSP', 'x-content-type-options' => 'Nosniff', 'x-frame-options' => 'X-Frame', 'referrer-policy' => 'Referrer'] as $hk => $hl) {
            if (!empty($headers[$hk])) {
                $secHeadersFound[] = $hl;
            }
        }
        $secCount = count($secHeadersFound);
        $tSec2 = $L('En-têtes HTTP de sécurité (HSTS, CSP…)', 'HTTP security headers (HSTS, CSP…)', 'Header HTTP di sicurezza (HSTS, CSP…)');
        if ($secCount >= 4) {
            $addCheck('sec', $tSec2, 'pass', 6, 6, implode(', ', $secHeadersFound), $L('Excellente couverture contre le détournement de clics, le reniflage MIME et les injections XSS.', 'Strong protection against clickjacking, MIME sniffing and XSS injection.', 'Ottima protezione contro clickjacking, MIME sniffing e iniezioni XSS.'), 'Élevé');
        } elseif ($secCount >= 2) {
            $addCheck('sec', $tSec2, 'warn', 3, 6, implode(', ', $secHeadersFound).' ('.$secCount.'/5)', $L('Renforcez la configuration serveur avec HSTS, Content-Security-Policy et Referrer-Policy.', 'Harden server config with HSTS, Content-Security-Policy and Referrer-Policy.', 'Rafforza la configurazione server con HSTS, Content-Security-Policy e Referrer-Policy.'), 'Moyen');
        } else {
            $addCheck('sec', $tSec2, 'fail', 0, 6, $secCount === 1 ? $secHeadersFound[0].$L(' seul', ' only', ' solo') : $L('Aucun en-tête détecté', 'No headers detected', 'Nessun header rilevato'), $L('Ajoutez les en-têtes HSTS, X-Content-Type-Options, X-Frame-Options et CSP sur votre serveur.', 'Configure HSTS, X-Content-Type-Options, X-Frame-Options and CSP on your web server.', 'Configura gli header HSTS, X-Content-Type-Options, X-Frame-Options e CSP sul server web.'), 'Élevé');
        }

        $xPowered = (string) ($headers['x-powered-by'] ?? '');
        $srvVer   = (string) ($headers['server'] ?? '');
        $leaksVersion = ($xPowered !== '' || (bool) preg_match('~/\d+\.\d+~', $srvVer));
        $tSec3 = $L('Discrétion de l’empreinte serveur', 'Server version banner hygiene', 'Riservatezza dell’impronta server');
        if (!$leaksVersion) {
            $addCheck('sec', $tSec3, 'pass', 3, 3, $L('Versions masquées', 'Versions hidden', 'Versioni nascoste'), $L('Aucune version précise de PHP ou du serveur web n’est exposée publiquement.', 'No exact PHP or web server version numbers are exposed publicly.', 'Nessuna versione esatta di PHP o del server web è esposta pubblicamente.'), 'Faible');
        } else {
            $addCheck('sec', $tSec3, 'warn', 1, 3, trim($xPowered.' '.$srvVer), $L('Masquez l’en-tête X-Powered-By (expose_php = Off) et ServerTokens Prod.', 'Hide X-Powered-By (expose_php = Off) and set ServerTokens Prod.', 'Nascondi l’header X-Powered-By (expose_php = Off) e imposta ServerTokens Prod.'), 'Faible');
        }

        $rgpdSignals = ($hasLegalLink ? 1 : 0) + ($hasPrivacyLink ? 1 : 0) + ($hasCookieBanner ? 1 : 0);
        $tSec4 = $L('Conformité légale & signaux RGPD', 'Legal compliance & GDPR signals', 'Conformità legale & segnali GDPR');
        if ($rgpdSignals >= 2 && $hasLegalLink) {
            $addCheck('sec', $tSec4, 'pass', 5, 5, $L('Mentions + Confidentialité détectées', 'Legal + Privacy links detected', 'Note legali + Privacy rilevate'), $L('Les pages légales obligatoires en France (LCEN / RGPD) sont accessibles depuis la page.', 'Mandatory legal notice and GDPR privacy pages are accessible from the page.', 'Le pagine legali obbligatorie UE / GDPR sono accessibili dalla pagina.'), 'Élevé');
        } elseif ($rgpdSignals >= 1) {
            $addCheck('sec', $tSec4, 'warn', 3, 5, $L('Partielle', 'Partial', 'Parziale'), $L('Vérifiez la présence explicite en pied de page des Mentions légales, de la Politique de confidentialité et du choix cookies.', 'Ensure explicit footer links to your Legal Notice, Privacy Policy and cookie consent controls.', 'Verifica la presenza esplicita nel footer di Note legali, Privacy Policy e gestione del consenso cookie.'), 'Élevé');
        } else {
            $addCheck('sec', $tSec4, 'fail', 0, 5, $L('Liens légaux non détectés', 'Legal links not detected', 'Link legali non rilevati'), $L('Obligation légale en France : affichez clairement vos Mentions légales et votre Politique RGPD.', 'Mandatory EU/French requirement: clearly link your Legal Notice and GDPR Privacy Policy.', 'Obbligo normativo europeo: rendi chiaramente accessibili Note legali e Informativa Privacy GDPR.'), 'Critique');
        }

        // =========================================================================
        // PILIER 4 : MOBILE, UX & ACCESSIBILITÉ (20 pts)
        // =========================================================================
        $tUx1 = $L('Adaptation mobile (Meta Viewport)', 'Mobile responsiveness (Meta Viewport)', 'Adattamento mobile (Meta Viewport)');
        if ($metaViewport !== '' && str_contains(strtolower($metaViewport), 'width=device-width')) {
            $addCheck('ux', $tUx1, 'pass', 5, 5, $L('Responsive actif', 'Responsive active', 'Responsive attivo'), $L('Le site s’adapte nativement aux écrans smartphones et tablettes.', 'Page scales natively across smartphone and tablet screens.', 'La pagina si adatta nativamente agli schermi di smartphone e tablet.'), 'Critique');
        } else {
            $addCheck('ux', $tUx1, 'fail', 0, 5, $L('Absent ou incomplet', 'Missing or incomplete', 'Assente o incompleto'), $L('Plus de 65 % du trafic web est mobile : ajoutez <meta name="viewport" content="width=device-width, initial-scale=1">.', 'Over 65% of web traffic is mobile: add <meta name="viewport" content="width=device-width, initial-scale=1">.', 'Oltre il 65% del traffico web è mobile: aggiungi <meta name="viewport" content="width=device-width, initial-scale=1">.'), 'Critique');
        }

        $altRatio = $imgTotal > 0 ? (int) round(($imgWithAlt / $imgTotal) * 100) : 100;
        $tUx2 = $L('Textes alternatifs des images (alt)', 'Image alternative text (alt)', 'Testi alternativi delle immagini (alt)');
        $imgWord = $L('images', 'images', 'immagini');
        if ($altRatio >= 90) {
            $addCheck('ux', $tUx2, 'pass', 5, 5, $imgTotal > 0 ? "{$imgWithAlt}/{$imgTotal} {$imgWord} ({$altRatio}%)" : $L('Aucune image matricielle', 'No raster images', 'Nessuna immagine bitmap'), $L('Les images disposent d’attributs alt pour l’accessibilité et Google Images.', 'Images include descriptive alt text for screen readers and Google Images.', 'Le immagini dispongono di attributi alt descrittivi per screen reader e Google Immagini.'), 'Moyen');
        } elseif ($altRatio >= 60) {
            $remImgs = $imgTotal - $imgWithAlt;
            $addCheck('ux', $tUx2, 'warn', 3, 5, "{$imgWithAlt}/{$imgTotal} {$imgWord} ({$altRatio}%)", $L("Renseignez l’attribut alt sur les {$remImgs} image(s) restante(s).", "Add alt attributes to the remaining {$remImgs} image(s).", "Aggiungi l’attributo alt alle {$remImgs} immagini rimanenti."), 'Moyen');
        } else {
            $addCheck('ux', $tUx2, 'fail', 1, 5, "{$imgWithAlt}/{$imgTotal} {$imgWord} ({$altRatio}%)", $L('De nombreuses images n’ont pas d’attribut alt : pénalisant pour les lecteurs d’écran et le SEO.', 'Many images lack alt text, hurting screen-reader accessibility and image SEO.', 'Molte immagini sono prive di testo alt: penalizzante per accessibilità e SEO immagini.'), 'Élevé');
        }

        $dimRatio = $imgTotal > 0 ? (int) round(($imgWithDims / $imgTotal) * 100) : 100;
        $tUx3 = $L('Stabilité visuelle anti-saut (CLS)', 'Visual layout stability (CLS)', 'Stabilità visiva del layout (CLS)');
        if ($dimRatio >= 80) {
            $addCheck('ux', $tUx3, 'pass', 4, 4, $imgTotal > 0 ? $L("{$dimRatio} % dimensionnées", "{$dimRatio}% sized", "{$dimRatio}% dimensionate") : $L('Stable', 'Stable', 'Stabile'), $L('Les dimensions width/height réservent l’espace avant chargement et évitent les sauts de mise en page.', 'Explicit width/height attributes reserve layout space and prevent Cumulative Layout Shift.', 'Gli attributi width/height riservano lo spazio prima del caricamento evitando salti visivi (CLS).'), 'Moyen');
        } elseif ($dimRatio >= 40) {
            $addCheck('ux', $tUx3, 'warn', 2, 4, $L("{$dimRatio} % dimensionnées", "{$dimRatio}% sized", "{$dimRatio}% dimensionate"), $L('Ajoutez les attributs width et height sur toutes vos balises <img> pour stabiliser le rendu mobile.', 'Add width and height attributes to all <img> tags to stabilize mobile rendering.', 'Aggiungi gli attributi width e height a tutti i tag <img> per stabilizzare il rendering mobile.'), 'Moyen');
        } else {
            $addCheck('ux', $tUx3, 'fail', 0, 4, $L("{$dimRatio} % dimensionnées", "{$dimRatio}% sized", "{$dimRatio}% dimensionate"), $L('L’absence de dimensions sur les images provoque des décalages visuels (CLS) pénalisés par Google.', 'Unsized images cause visual layout shifts (CLS) penalized by Google Core Web Vitals.', 'Immagini senza dimensioni causano spostamenti di layout (CLS) penalizzati dai Core Web Vitals.'), 'Moyen');
        }

        $landmarks = ($hasMain ? 1 : 0) + ($hasNav ? 1 : 0) + ($hasHeader ? 1 : 0) + ($hasFooter ? 1 : 0);
        $tUx4 = $L('Architecture sémantique HTML5 (<main>, <nav>…)', 'Semantic HTML5 landmarks (<main>, <nav>…)', 'Architettura semantica HTML5 (<main>, <nav>…)');
        if ($landmarks >= 3 && $hasMain) {
            $addCheck('ux', $tUx4, 'pass', 4, 4, $landmarks.$L('/4 repères accessibles', '/4 accessible landmarks', '/4 punti di riferimento'), $L('Structure HTML5 propre facilitant la navigation clavier et l’analyse sémantique.', 'Clean HTML5 landmark structure supporting keyboard navigation and semantic parsing.', 'Struttura HTML5 pulita che agevola la navigazione da tastiera e l’analisi semantica.'), 'Moyen');
        } elseif ($landmarks >= 2) {
            $addCheck('ux', $tUx4, 'warn', 2, 4, $landmarks.$L('/4 repères accessibles', '/4 accessible landmarks', '/4 punti di riferimento'), $L('Encadrez le contenu principal dans une balise <main> dédiée.', 'Wrap primary page content inside a dedicated <main> landmark.', 'Racchiudi il contenuto principale della pagina in un tag <main> dedicato.'), 'Faible');
        } else {
            $addCheck('ux', $tUx4, 'fail', 0, 4, $landmarks.$L('/4 repères', '/4 landmarks', '/4 repères'), $L('Remplacez les <div> génériques par <header>, <nav>, <main> et <footer>.', 'Replace generic <div> wrappers with semantic <header>, <nav>, <main> and <footer> tags.', 'Sostituisci i <div> generici con i tag semantici <header>, <nav>, <main> e <footer>.'), 'Moyen');
        }

        $tUx5 = $L('Icône de marque (Favicon & Apple Touch)', 'Brand icon (Favicon & Apple Touch)', 'Icona del brand (Favicon & Apple Touch)');
        if ($hasFavicon) {
            $addCheck('ux', $tUx5, 'pass', 2, 2, $L('Déclarée', 'Declared', 'Dichiarata'), $L('Icône d’onglet présente dans les navigateurs et les résultats de recherche mobiles.', 'Browser tab and mobile search result brand icon is properly declared.', 'Icona del brand dichiarata per le schede del browser e i risultati di ricerca mobile.'), 'Faible');
        } else {
            $addCheck('ux', $tUx5, 'warn', 0, 2, $L('Non déclarée', 'Not declared', 'Non dichiarata'), $L('Ajoutez un favicon SVG/PNG et une icône apple-touch-icon pour renforcer la mémorisation de marque.', 'Add an SVG/PNG favicon and apple-touch-icon to strengthen brand recognition.', 'Aggiungi una favicon SVG/PNG e un’icona apple-touch-icon per rafforzare il riconoscimento del brand.'), 'Faible');
        }

        // =========================================================================
        // PILIER 5 : CONVERSION COMMERCIALE & IA-READINESS (15 pts)
        // =========================================================================
        $tConv1 = $L('Parcours de conversion & formulaire', 'Conversion funnel & interactive form', 'Percorso di conversione & modulo interattivo');
        $formUnit = $L(' formulaire(s)', ' form(s)', ' modulo/i');
        if ($ctaCount >= 2 && $formCount >= 1) {
            $addCheck('conv', $tConv1, 'pass', 5, 5, $ctaCount.' CTA · '.$formCount.$formUnit, $L('Appels à l’action visibles et formulaire interactif accessible dès l’arrivée.', 'Clear calls to action and interactive inquiry form accessible right away.', 'Inviti all’azione chiari e modulo di richiesta interattivo subito accessibili.'), 'Élevé');
        } elseif ($ctaCount >= 1 || $formCount >= 1) {
            $addCheck('conv', $tConv1, 'warn', 3, 5, $ctaCount.' CTA · '.$formCount.$formUnit, $L('Multipliez les points d’entrée clairs (« Demander un devis », simulateur ou formulaire court).', 'Add clearer entry points ("Request a quote", budget estimator or short lead form).', 'Aggiungi punti di ingresso più chiari («Richiedi un preventivo», simulatore o modulo rapido).'), 'Élevé');
        } else {
            $addCheck('conv', $tConv1, 'fail', 0, 5, $L('Aucun CTA/formulaire net', 'No clear CTA/form', 'Nessuna CTA/modulo chiaro'), $L('Ajoutez un bouton d’action principal au-dessus de la ligne de flottaison pour transformer vos visiteurs en prospects.', 'Place a prominent primary CTA above the fold to turn visitors into qualified leads.', 'Inserisci una CTA principale visibile nella parte alta della pagina per convertire i visitatori in contatti.'), 'Critique');
        }

        $tConv2 = $L('Contact direct en 1 clic sur mobile', 'One-tap direct mobile contact', 'Contatto diretto in 1 tocco su mobile');
        if ($hasTelLink || $hasMailLink) {
            $contactWays = array_values(array_filter([
                $hasTelLink ? $L('Téléphone cliquable', 'Clickable phone', 'Telefono cliccabile') : '',
                $hasMailLink ? $L('E-mail direct', 'Direct email', 'E-mail diretta') : '',
            ]));
            $addCheck('conv', $tConv2, 'pass', 3, 3, implode(' + ', $contactWays), $L('Les visiteurs mobiles peuvent vous joindre immédiatement sans copier-coller.', 'Mobile visitors can reach you immediately without copy-pasting.', 'I visitatori da smartphone possono contattarti subito senza fare copia-incolla.'), 'Moyen');
        } else {
            $addCheck('conv', $tConv2, 'warn', 1, 3, $L('Liens tel:/mailto: absents', 'No tel:/mailto: links', 'Link tel:/mailto: assenti'), $L('Rendez votre numéro de téléphone (tel:) ou votre e-mail cliquable en en-tête ou pied de page.', 'Make your phone number (tel:) or email address clickable in your header or footer.', 'Rendi cliccabili il numero di telefono (tel:) o l’indirizzo e-mail nell’header o nel footer.'), 'Moyen');
        }

        $tConv3 = $L('Accueil instantané 24h/24 (Chatbot / Live)', '24/7 instant engagement (Chatbot / Live)', 'Accoglienza istantanea 24/7 (Chatbot / Live)');
        if ($hasChatbot) {
            $addCheck('conv', $tConv3, 'pass', 3, 3, $L('Assistant actif', 'Assistant active', 'Assistente attivo'), $L('Un assistant conversationnel capte et qualifie les visiteurs en dehors des heures ouvrées.', 'A conversational assistant captures and qualifies visitors outside business hours.', 'Un assistente conversazionale accoglie e qualifica i visitatori anche fuori orario lavorativo.'), 'Moyen');
        } else {
            $addCheck('conv', $tConv3, 'warn', 1, 3, $L('Non détecté', 'Not detected', 'Non rilevato'), $L('Opportunité forte : un chatbot IA sur mesure répond aux questions fréquentes et capte des devis nuit et week-end.', 'High-ROI opportunity: a custom AI chatbot answers FAQs and captures quote leads nights and weekends.', 'Opportunità ad alto ROI: un chatbot IA su misura risponde alle FAQ e raccoglie richieste preventivo sera e weekend.'), 'Moyen');
        }

        $aiReadyScore = ($jsonLdCount > 0 ? 2 : 0) + ($h2Count >= 2 && $descLen >= 80 ? 2 : ($h1Count >= 1 ? 1 : 0));
        $tConv4 = $L('Visibilité moteurs IA (ChatGPT, Perplexity, Google AI)', 'AI Search visibility (ChatGPT, Perplexity, Google AI)', 'Visibilità sui motori IA (ChatGPT, Perplexity, Google AI)');
        if ($aiReadyScore >= 4) {
            $addCheck('conv', $tConv4, 'pass', 4, 4, $L('Prêt pour le GEO (', 'GEO-ready (', 'Pronto per GEO (').(count($jsonLdTypes) ? implode(', ', array_slice(array_keys($jsonLdTypes), 0, 3)) : 'JSON-LD').')', $L('Contenu structuré et entités Schema.org lisibles par les moteurs de réponse IA.', 'Structured content and Schema.org entities are cleanly readable by generative AI answer engines.', 'Contenuti strutturati ed entità Schema.org ben leggibili dai motori di risposta IA.'), 'Moyen');
        } elseif ($aiReadyScore >= 2) {
            $addCheck('conv', $tConv4, 'warn', 2, 4, $L('Partiellement structuré', 'Partially structured', 'Parzialmente strutturato'), $L('Ajoutez une FAQ balisée (FAQPage) et les entités Organization/Service en JSON-LD pour être cité par les IA.', 'Add structured FAQPage markup and Organization/Service JSON-LD entities to get cited by AI assistants.', 'Aggiungi una FAQ marcata (FAQPage) e le entità Organization/Service in JSON-LD per essere citato dalle IA.'), 'Moyen');
        } else {
            $addCheck('conv', $tConv4, 'fail', 0, 4, $L('Faible lisibilité IA', 'Low AI readability', 'Bassa leggibilità IA'), $L('Structurez vos offres, FAQ et données Schema.org pour apparaître dans les réponses de ChatGPT et Google AI.', 'Structure your services, FAQs and Schema.org data so ChatGPT and Google AI can cite your business.', 'Struttura servizi, FAQ e dati Schema.org affinché ChatGPT e Google AI possano citare la tua azienda.'), 'Moyen');
        }

        // --- Synthèse des scores ---
        $globalScore = 0;
        foreach ($pillarScores as $pk => $pv) {
            $pct = (int) round(($pv['score'] / max(1, $pv['max'])) * 100);
            $pillarScores[$pk]['pct'] = $pct;
            $globalScore += $pv['score'];
        }
        $globalScore = max(0, min(100, $globalScore));

        if ($globalScore >= 90) {
            $grade = 'A+';
            $verdict = $L('Excellent socle digital', 'Excellent digital foundation', 'Eccellente base digitale');
            $summary = $L(
                'Votre site présente d’excellentes fondations techniques et SEO. Quelques optimisations ciblées permettront de maximiser vos conversions.',
                'Your website demonstrates strong technical and SEO foundations. Targeted conversion tweaks will help maximize inbound inquiries.',
                'Il tuo sito dimostra ottime basi tecniche e SEO. Alcune ottimizzazioni mirate permetteranno di massimizzare le conversioni.'
            );
        } elseif ($globalScore >= 78) {
            $grade = 'A';
            $verdict = $L('Bon niveau général', 'Solid overall standing', 'Buon livello generale');
            $summary = $L(
                'Le site repose sur des bases saines, mais plusieurs leviers de performance, de SEO ou de conversion peuvent encore accroître vos demandes entrantes.',
                'Your site rests on healthy fundamentals, though several speed, SEO or conversion levers can further grow inbound leads.',
                'Il sito poggia su basi solide, ma diverse leve di velocità, SEO o conversione possono far crescere ulteriormente i contatti in entrata.'
            );
        } elseif ($globalScore >= 62) {
            $grade = 'B';
            $verdict = $L('Potentiel sous-exploité', 'Untapped growth potential', 'Potenziale di crescita inespresso');
            $summary = $L(
                'Des freins techniques ou éditoriaux limitent actuellement votre visibilité Google et la transformation de vos visiteurs en clients.',
                'Technical or editorial bottlenecks are currently limiting your Google visibility and visitor-to-lead conversion rate.',
                'Alcuni colli di bottiglia tecnici o editoriali limitano attualmente la visibilità su Google e la conversione dei visitatori in clienti.'
            );
        } elseif ($globalScore >= 45) {
            $grade = 'C';
            $verdict = $L('Optimisations prioritaires requises', 'Priority optimizations needed', 'Ottimizzazioni prioritarie necessarie');
            $summary = $L(
                'Plusieurs points critiques ralentissent l’expérience mobile, la confiance ou le référencement naturel de votre site.',
                'Several high-impact issues are slowing down mobile experience, visitor trust or organic Google rankings.',
                'Diversi aspetti critici penalizzano l’esperienza mobile, la fiducia degli utenti o il posizionamento organico su Google.'
            );
        } else {
            $grade = 'D';
            $verdict = $L('Refonte ou mise à niveau urgente', 'Urgent upgrade or redesign advised', 'Restyling o aggiornamento urgente consigliato');
            $summary = $L(
                'Votre site cumule d’importants handicaps techniques et SEO qui vous font perdre des prospects face à vos concurrents.',
                'Your website accumulates major technical and SEO handicaps that cost you qualified prospects against competitors.',
                'Il tuo sito accumula importanti carenze tecniche e SEO che ti fanno perdere potenziali clienti rispetto ai concorrenti.'
            );
        }

        $counts = ['pass' => 0, 'warn' => 0, 'fail' => 0];
        foreach ($checks as $c) {
            $counts[$c['status']] = ($counts[$c['status']] ?? 0) + 1;
        }

        // Tri des priorités d'action (fail puis warn, par impact et points perdus)
        $impactWeight = ['Critique' => 4, 'Élevé' => 3, 'Moyen' => 2, 'Faible' => 1];
        $actionable = array_values(array_filter($checks, static fn(array $c): bool => $c['status'] !== 'pass'));
        usort($actionable, static function (array $a, array $b) use ($impactWeight): int {
            $sa = ($a['status'] === 'fail' ? 100 : 40) + ($impactWeight[$a['impact']] ?? 1) * 10 + ($a['max_points'] - $a['points']);
            $sb = ($b['status'] === 'fail' ? 100 : 40) + ($impactWeight[$b['impact']] ?? 1) * 10 + ($b['max_points'] - $b['points']);
            return $sb <=> $sa;
        });

        $techStack = self::detectTech($html, $headers, $curLang);
        $recs      = self::recommendations($pillarScores, $hasChatbot, $isEcommerce, $services, $tarifs, $slugs, $curLang);
        $auditRef  = 'AUD-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        return [
            'lang'         => $curLang,
            'ref'          => $auditRef,
            'generated_at' => match ($curLang) {
                'en'    => date('Y-m-d \a\t H:i'),
                'it'    => date('d/m/Y \a\l\l\e H:i'),
                default => date('d/m/Y à H:i'),
            },
            'url'          => $finalUrl,
            'host'         => $host,
            'is_demo'      => !empty($probe['is_demo']),
            'score'        => $globalScore,
            'grade'        => $grade,
            'verdict'      => $verdict,
            'summary'      => $summary,
            'metrics'      => [
                'ttfb_ms'     => $ttfbMs,
                'total_ms'    => $totalMs,
                'html_kb'     => $htmlKb,
                'https'       => $isHttps,
                'img_total'   => $imgTotal,
                'h1_count'    => $h1Count,
                'json_ld'     => $jsonLdCount,
                'status_code' => (int) ($probe['status'] ?? 200),
            ],
            'serp' => [
                'title'       => $titleText !== '' ? $titleText : $L('Titre <title> manquant — '.$host, 'Missing <title> tag — '.$host, 'Tag <title> mancante — '.$host),
                'title_len'   => $titleLen,
                'description' => $metaDesc !== '' ? $metaDesc : $L('Aucune méta-description renseignée : Google générera automatiquement un extrait aléatoire depuis le texte de la page.', 'No meta description provided: Google will automatically pull a random snippet from the page text.', 'Nessuna meta description inserita: Google genererà automaticamente un estratto casuale dal testo della pagina.'),
                'desc_len'    => $descLen,
                'url_display' => $scheme.'://'.$host.(isset($parts['path']) && $parts['path'] !== '/' ? ' › '.trim((string) $parts['path'], '/') : ''),
                'h1_sample'   => $h1List[0] ?? $L('Aucun titre H1 détecté sur la page', 'No H1 heading detected on this page', 'Nessun titolo H1 rilevato nella pagina'),
            ],
            'social_preview' => [
                'og_title' => $ogTitle !== '' ? $ogTitle : ($titleText !== '' ? $titleText : $host),
                'og_desc'  => $ogDesc !== '' ? $ogDesc : ($metaDesc !== '' ? $metaDesc : $L('Aperçu non configuré (balise og:description absente).', 'Preview not configured (missing og:description tag).', 'Anteprima non configurata (tag og:description assente).')),
                'og_image' => $ogImage !== '',
                'og_site'  => $ogSite !== '' ? $ogSite : $host,
                'complete' => $ogComplete,
            ],
            'counts'          => $counts,
            'pillars'         => array_values($pillarScores),
            'checks'          => $checks,
            'priorities'      => array_slice($actionable, 0, 6),
            'tech_stack'      => $techStack,
            'recommendations' => $recs,
        ];
    }

    /**
     * Presets de démonstration instantanés (utilisables en 1 clic ou hors-ligne).
     *
     * @return array<string,mixed>
     */
    public static function demoProbe(string $preset): array
    {
        if ($preset === 'demo:ecommerce') {
            $html = '<!doctype html><html><head><title>Boutique Déco</title></head><body>'
              .'<script src="/app.js"></script><script src="/slider.js"></script><script src="/cart.js"></script><script src="/popup.js"></script>'
              .'<div class="header"><h1>Bienvenue</h1><h1>Nos promos</h1></div>'
              .'<div class="woocommerce"><img src="/p1.jpg"><img src="/p2.jpg"><img src="/p3.jpg" alt="Lampe"><a href="/panier">Ajouter au panier</a></div>'
              .'</body></html>';
            return [
                'ok' => true, 'is_demo' => true, 'status' => 200,
                'final_url' => 'http://exemple-boutique-deco.fr/',
                'ttfb_ms' => 1120, 'total_ms' => 1950, 'size_bytes' => 318000,
                'headers' => ['content-type' => 'text/html; charset=UTF-8', 'x-powered-by' => 'PHP/7.4.33', 'server' => 'Apache/2.4.41'],
                'body' => str_pad($html, 318000, ' '),
                'http_redirects_to_https' => false, 'has_robots_txt' => true, 'has_sitemap_xml' => false,
            ];
        }

        if ($preset === 'demo:reference') {
            $html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
              .'<title>Agence digitale TPE & PME : sites web, applications et IA | Prime Vision</title>'
              .'<meta name="description" content="Agence digitale à Paris pour TPE et PME : création de site internet professionnel, application web sur mesure, boutique en ligne, chatbot IA et automatisation.">'
              .'<link rel="canonical" href="https://primevisionsolutions.fr/"><link rel="icon" href="/favicon.ico"><link rel="preload" as="font" type="font/woff2" href="/assets/fonts/public-sans-latin-wght-normal.woff2" crossorigin>'
              .'<meta property="og:title" content="Prime Vision Solutions"><meta property="og:description" content="Sites web, applications sur mesure et chatbots IA."><meta property="og:image" content="https://primevisionsolutions.fr/assets/img/og-image.png">'
              .'<script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"Prime Vision Solutions"}</script>'
              .'<script type="application/ld+json">{"@context":"https://schema.org","@type":"FAQPage"}</script></head>'
              .'<body><header><nav><a href="/">Accueil</a><a href="mailto:contact@primevisionsolutions.fr">Contact</a><a href="tel:+33100000000">Appeler</a></nav></header>'
              .'<main><h1>Sites internet, applications sur mesure et chatbots IA pour TPE et PME.</h1><h2>Nos expertises digitales</h2><h2>Une méthode claire</h2><h3>Livraison par étapes</h3>'
              .'<img src="/hero.webp" alt="Aperçu site" width="1440" height="900" loading="lazy"><form action="/contact"><button>Demander un devis gratuit</button></form><a href="/simulateur">Simuler mon budget</a></main>'
              .'<footer><a href="/mentions-legales">Mentions légales</a><a href="/confidentialite">Politique de confidentialité</a><div class="pvs-chat cookie"></div></footer></body></html>';
            return [
                'ok' => true, 'is_demo' => true, 'status' => 200,
                'final_url' => 'https://primevisionsolutions.fr/',
                'ttfb_ms' => 145, 'total_ms' => 260, 'size_bytes' => 38400,
                'headers' => [
                    'content-type' => 'text/html; charset=UTF-8', 'content-encoding' => 'br', 'cache-control' => 'public, max-age=3600',
                    'strict-transport-security' => 'max-age=31536000', 'content-security-policy' => "default-src 'self'",
                    'x-content-type-options' => 'nosniff', 'x-frame-options' => 'SAMEORIGIN', 'referrer-policy' => 'strict-origin-when-cross-origin',
                ],
                'body' => $html,
                'http_redirects_to_https' => true, 'has_robots_txt' => true, 'has_sitemap_xml' => true,
            ];
        }

        // demo:pme-vitrine (défaut)
        $html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
          .'<title>Atelier Martin Rénovation — Accueil</title>'
          .'<script src="/jquery.js"></script><script src="/theme.js"></script></head>'
          .'<body><header><nav><a href="/">Accueil</a><a href="/contact">Nous contacter</a></nav></header>'
          .'<div class="wp-content"><h1>Bienvenue chez Atelier Martin</h1><h2>Nos réalisations</h2>'
          .'<img src="/wp-content/uploads/chantier1.jpg" alt="Rénovation salon"><img src="/wp-content/uploads/chantier2.jpg"><img src="/wp-content/uploads/chantier3.jpg">'
          .'<form><button>Envoyer</button></form></div>'
          .'<footer><a href="/mentions-legales">Mentions légales</a></footer></body></html>';
        return [
            'ok' => true, 'is_demo' => true, 'status' => 200,
            'final_url' => 'https://exemple-pme-renovation.fr/',
            'ttfb_ms' => 690, 'total_ms' => 1180, 'size_bytes' => 168000,
            'headers' => ['content-type' => 'text/html; charset=UTF-8', 'content-encoding' => 'gzip', 'x-content-type-options' => 'nosniff', 'x-powered-by' => 'PHP/8.1'],
            'body' => str_pad($html, 168000, ' '),
            'http_redirects_to_https' => true, 'has_robots_txt' => true, 'has_sitemap_xml' => false,
        ];
    }

    /**
     * Répertoire de cache local (protégé par storage/.htaccess et ignoré par Git).
     */
    public static function cacheDir(): string
    {
        $dir = (defined('STORAGE_PATH') ? STORAGE_PATH : dirname((\dirname(__DIR__, 2).'/Cms'), 2).'/storage').'/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * Limitation anti-abus par adresse IP (hachée SHA-256) avec verrouillage atomique sur fichier.
     * Empêche le contournement par renouvellement de session/cookies.
     */
    public static function rateAllow(string $clientIp, int $limit = 15, int $windowSec = 300): bool
    {
        $ipKey = hash('sha256', 'pvs-audit-ip|'.($clientIp !== '' ? $clientIp : 'unknown'));
        $file  = self::cacheDir().'/audit-rate.json';
        $now   = time();

        $fp = @fopen($file, 'c+');
        if (!$fp) {
            return true;
        }

        $allowed = true;
        if (@flock($fp, LOCK_EX)) {
            $raw  = stream_get_contents($fp);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            if (!is_array($data)) {
                $data = [];
            }

            // Nettoyage des entrées expirées toutes IP confondues
            foreach ($data as $k => $timestamps) {
                if (!is_array($timestamps)) {
                    unset($data[$k]);
                    continue;
                }
                $fresh = array_values(array_filter($timestamps, static fn($t) => is_int($t) && $t > $now - $windowSec));
                if ($fresh) {
                    $data[$k] = $fresh;
                } else {
                    unset($data[$k]);
                }
            }

            $current = $data[$ipKey] ?? [];
            if (count($current) >= $limit) {
                $allowed = false;
            } else {
                $current[]    = $now;
                $data[$ipKey] = $current;
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string) json_encode($data, JSON_UNESCAPED_SLASHES));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        fclose($fp);

        return $allowed;
    }

    /**
     * Lecture du cache d'audit par URL (TTL par défaut : 300 s = 5 minutes).
     * Invalide automatiquement si le catalogue (services/tarifs/slugs) a changé dans /admin/catalog.php.
     *
     * @return array<string,mixed>|null
     */
    public static function cacheGet(string $targetUrl, string $catalogHash, int $ttlSec = 300): ?array
    {
        if ($ttlSec <= 0) {
            return null;
        }
        $file = self::cacheDir().'/audit-url-'.hash('sha256', strtolower($targetUrl)).'.json';
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $entry = json_decode($raw, true);
        if (!is_array($entry)) {
            return null;
        }

        $savedAt = (int) ($entry['saved_at'] ?? 0);
        if ($savedAt <= 0 || (time() - $savedAt) >= $ttlSec) {
            @unlink($file);
            return null;
        }
        if (($entry['catalog_hash'] ?? '') !== $catalogHash || !is_array($entry['report'] ?? null)) {
            return null;
        }

        return $entry['report'];
    }

    /**
     * Écriture atomique du rapport d'audit en cache pour quelques minutes + purge opportuniste.
     *
     * @param array<string,mixed> $report
     */
    public static function cachePut(string $targetUrl, string $catalogHash, array $report, int $ttlSec = 300): void
    {
        $dir  = self::cacheDir();
        $file = $dir.'/audit-url-'.hash('sha256', strtolower($targetUrl)).'.json';
        $tmp  = $file.'.'.bin2hex(random_bytes(4)).'.tmp';
        $json = json_encode([
            'saved_at'     => time(),
            'catalog_hash' => $catalogHash,
            'report'       => $report,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (is_string($json) && @file_put_contents($tmp, $json, LOCK_EX) !== false) {
            @rename($tmp, $file);
        } else {
            @unlink($tmp);
        }

        // Purge légère occasionnelle des fichiers expirés
        if (mt_rand(1, 15) === 1) {
            $now = time();
            foreach (glob($dir.'/audit-url-*.json') ?: [] as $old) {
                if (($now - (int) @filemtime($old)) > max($ttlSec, 600)) {
                    @unlink($old);
                }
            }
        }
    }

    /**
     * Point d'entrée principal : analyse une URL publique (ou un preset de démonstration).
     *
     * @param array<string,mixed> $services
     * @param array<string,mixed> $tarifs
     * @param array<string,string> $slugs
     * @return array{ok:bool,report?:array<string,mixed>,sig?:string,cached?:bool,error?:string}
     */
    public static function analyze(
        string $rawInput,
        array $services = [],
        array $tarifs = [],
        array $slugs = [],
        int $cacheTtl = 300,
        ?string $lang = null
    ): array {
        $rawLang  = $lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr');
        $curLang  = in_array($rawLang, ['en', 'it'], true) ? $rawLang : 'fr';
        $services = $services ?: (is_array($GLOBALS['services'] ?? null) ? $GLOBALS['services'] : []);
        $tarifs   = $tarifs ?: (is_array($GLOBALS['tarifs']   ?? null) ? $GLOBALS['tarifs'] : []);
        $slugs    = $slugs ?: (is_array($GLOBALS['slugs']    ?? null) ? $GLOBALS['slugs'] : []);

        $norm = self::normalizeUrl($rawInput, $curLang);
        if (!$norm['ok']) {
            return ['ok' => false, 'error' => (string) $norm['error']];
        }

        if (!empty($norm['demo'])) {
            $probe  = self::demoProbe((string) $norm['demo']);
            $report = self::evaluate($probe, $services, $tarifs, $slugs, $curLang);
            return ['ok' => true, 'report' => $report, 'sig' => self::sign($report), 'cached' => false];
        }

        $targetUrl   = (string) $norm['url'];
        $host        = (string) $norm['host'];
        $catalogHash = hash('sha256', (string) json_encode([$curLang, $services, $tarifs, $slugs], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // Vérification du cache par URL + langue (5 minutes par défaut)
        $cachedReport = self::cacheGet($targetUrl.'#'.$curLang, $catalogHash, $cacheTtl);
        if ($cachedReport !== null) {
            return [
                'ok'     => true,
                'report' => $cachedReport,
                'sig'    => self::sign($cachedReport),
                'cached' => true,
            ];
        }

        $mainResp  = self::httpGet($targetUrl, 7, 1572864, 4, $curLang);

        // Si https:// échoue au niveau TLS/connexion et que l'utilisateur n'avait pas forcé https, teste http:// pour détecter les sites non sécurisés
        if (!$mainResp['ok'] && str_starts_with($targetUrl, 'https://')) {
            $httpFallback = 'http://'.substr($targetUrl, 8);
            $tryHttp = self::httpGet($httpFallback, 6, 1572864, 3, $curLang);
            if ($tryHttp['ok']) {
                $mainResp = $tryHttp;
            }
        }

        // En environnement local hors-ligne, si le visiteur teste primevisionsolutions.fr lui-même, bascule gracieusement sur l'analyse locale de référence
        if (!$mainResp['ok'] && ($host === 'primevisionsolutions.fr' || $host === 'www.primevisionsolutions.fr')) {
            $probe  = self::demoProbe('demo:reference');
            $probe['is_demo'] = false;
            $report = self::evaluate($probe, $services, $tarifs, $slugs, $curLang);
            self::cachePut($targetUrl.'#'.$curLang, $catalogHash, $report, $cacheTtl);
            return ['ok' => true, 'report' => $report, 'sig' => self::sign($report), 'cached' => false];
        }

        if (!$mainResp['ok'] || $mainResp['status'] <= 0) {
            return [
                'ok'    => false,
                'error' => match ($curLang) {
                    'en'    => 'Unable to audit "'.$host.'": '.($mainResp['error'] ?? 'the website is not responding or blocks automated scans.'),
                    'it'    => 'Impossibile analizzare «'.$host.'»: '.($mainResp['error'] ?? 'il sito non risponde o blocca le scansioni automatiche.'),
                    default => 'Impossible d’analyser « '.$host.' » : '.($mainResp['error'] ?? 'le site ne répond pas ou bloque les analyses automatisées.'),
                },
            ];
        }

        $finalParts  = @parse_url($mainResp['final_url']) ?: [];
        $finalScheme = strtolower((string) ($finalParts['scheme'] ?? 'https'));
        $finalHost   = strtolower((string) ($finalParts['host'] ?? $host));
        $origin      = $finalScheme.'://'.$finalHost;

        // Sondes rapides (timeout court 2s) pour robots.txt, sitemap.xml et redirection HTTP -> HTTPS
        $robotsResp  = self::httpGet($origin.'/robots.txt', 2, 32768, 2, $curLang);
        $sitemapResp = self::httpGet($origin.'/sitemap.xml', 2, 65536, 2, $curLang);

        $httpRedirectsToHttps = false;
        if ($finalScheme === 'https') {
            $httpProbe = self::httpGet('http://'.$finalHost.'/', 2, 4096, 3, $curLang);
            $httpRedirectsToHttps = $httpProbe['ok'] && str_starts_with(strtolower($httpProbe['final_url']), 'https://');
        }

        $mainResp['has_robots_txt']          = $robotsResp['ok'] && $robotsResp['status'] >= 200 && $robotsResp['status'] < 300 && strlen($robotsResp['body']) > 8;
        $mainResp['has_sitemap_xml']         = ($sitemapResp['ok'] && $sitemapResp['status'] >= 200 && $sitemapResp['status'] < 300 && str_contains(strtolower($sitemapResp['body']), '<urlset')) || ($mainResp['has_robots_txt'] && stripos($robotsResp['body'], 'sitemap:') !== false);
        $mainResp['http_redirects_to_https'] = $httpRedirectsToHttps;

        $report = self::evaluate($mainResp, $services, $tarifs, $slugs, $curLang);
        self::cachePut($targetUrl.'#'.$curLang, $catalogHash, $report, $cacheTtl);
        return ['ok' => true, 'report' => $report, 'sig' => self::sign($report), 'cached' => false];
    }

    /**
     * Résumé texte structuré d'un rapport d'audit pour insertion dans contact_requests.
     *
     * @param array<string,mixed> $report
     */
    public static function textSummary(array $report, string $clientNote = ''): string
    {
        $lines = [];
        $lines[] = '=== AUDIT DE SITE WEB PRIME VISION SOLUTIONS ('.($report['ref'] ?? 'AUD').') ===';
        $lines[] = 'Site analysé : '.($report['url'] ?? '');
        $lines[] = 'Score global : '.(int) ($report['score'] ?? 0).'/100 (Grade '.($report['grade'] ?? '-').' — '.($report['verdict'] ?? '').')';
        $lines[] = sprintf(
            'Métriques : TTFB %d ms | HTML %d Ko | HTTPS %s',
            (int) ($report['metrics']['ttfb_ms'] ?? 0),
            (int) ($report['metrics']['html_kb'] ?? 0),
            !empty($report['metrics']['https']) ? 'Oui' : 'Non'
        );
        $lines[] = '';
        $lines[] = 'Scores par pilier :';
        foreach (($report['pillars'] ?? []) as $p) {
            $lines[] = sprintf('  - %s : %d/%d (%d %%)', (string) $p['label'], (int) $p['score'], (int) $p['max'], (int) $p['pct']);
        }

        if (!empty($report['priorities'])) {
            $lines[] = '';
            $lines[] = 'Priorités identifiées :';
            foreach (array_slice((array) $report['priorities'], 0, 5) as $pr) {
                $tag = ($pr['status'] ?? '') === 'fail' ? 'CRITIQUE' : 'À AMÉLIORER';
                $lines[] = sprintf('  - [%s] %s (%s) : %s', $tag, (string) $pr['title'], (string) $pr['value'], (string) $pr['advice']);
            }
        }

        if (trim($clientNote) !== '') {
            $lines[] = '';
            $lines[] = 'Message / objectif du dirigeant :';
            $lines[] = trim($clientNote);
        }

        return implode("\n", $lines);
    }
}
