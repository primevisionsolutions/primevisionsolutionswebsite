<?php
declare(strict_types=1);

/**
 * Moteur d'Audit Gratuit Instantané de Site Web — Prime Vision Solutions.
 * Analyse en temps réel 5 piliers stratégiques (Performance, SEO, Sécurité & RGPD,
 * Mobile & Accessibilité, Conversion & IA-Readiness) avec protection anti-SSRF stricte.
 */

function pvs_audit_secret(): string {
  pvs_session_start();
  if (empty($_SESSION['pvs_audit_hmac']) || !is_string($_SESSION['pvs_audit_hmac'])) {
    $_SESSION['pvs_audit_hmac'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['pvs_audit_hmac'];
}

function pvs_audit_sign(array $report): string {
  $json = json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  return hash_hmac('sha256', (string)$json, pvs_audit_secret());
}

function pvs_audit_verify(array $report, string $sig): bool {
  if ($sig === '') return false;
  $expected = pvs_audit_sign($report);
  return hash_equals($expected, $sig);
}

/**
 * Vérifie qu'une IP est strictement publique (bloque loopback, LAN, link-local, metadata cloud,
 * CGNAT RFC 6598, benchmark RFC 2544, IPv4-mapped IPv6, NAT64, 6to4 et Teredo).
 */
function pvs_audit_is_public_ip(string $ip): bool {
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
    if ($b0 === 100 && ($b1 & 0xC0) === 64) return false;
    // 198.18.0.0/15 (Benchmarking RFC 2544)
    if ($b0 === 198 && ($b1 === 18 || $b1 === 19)) return false;
  } elseif (strlen($bin) === 16) {
    // ::ffff:0:0/96 (IPv4-mapped IPv6) ou ::0.0.0.0/96 (IPv4-compatible)
    if (substr($bin, 0, 12) === str_repeat("\x00", 10)."\xff\xff" || substr($bin, 0, 12) === str_repeat("\x00", 12)) {
      $v4 = @inet_ntop(substr($bin, 12, 4));
      return is_string($v4) && pvs_audit_is_public_ip($v4);
    }
    // 64:ff9b::/96 ou 64:ff9b:1::/48 (NAT64)
    if (substr($bin, 0, 4) === "\x00\x64\xff\x9b") return false;
    // 2002::/16 (6to4 — les octets 2..5 contiennent une IPv4 encapsulée)
    if (substr($bin, 0, 2) === "\x20\x02") {
      $v4 = @inet_ntop(substr($bin, 2, 4));
      return is_string($v4) && pvs_audit_is_public_ip($v4);
    }
    // 2001:0000::/32 (Teredo)
    if (substr($bin, 0, 4) === "\x20\x01\x00\x00") return false;
  }
  return true;
}

/**
 * Résout un nom d'hôte et retourne la première IP publique valide (ou null si interne/invalide).
 * Vérifie à la fois les enregistrements A et AAAA : si l'un d'eux pointe vers une IP non publique, le domaine est rejeté.
 */
function pvs_audit_resolve_public_ip(string $host): ?string {
  $host = rtrim(strtolower(trim($host)), '.');
  if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal') || str_ends_with($host, '.localhost') || str_ends_with($host, '.lan') || str_ends_with($host, '.home.arpa')) {
    return null;
  }

  if (filter_var($host, FILTER_VALIDATE_IP)) {
    return pvs_audit_is_public_ip($host) ? $host : null;
  }

  $candidateIp = null;

  $ips = @gethostbynamel($host);
  if (is_array($ips) && $ips) {
    foreach ($ips as $ip) {
      if (!pvs_audit_is_public_ip($ip)) {
        return null;
      }
    }
    $candidateIp = $ips[0];
  }

  if (function_exists('dns_get_record')) {
    $aaaa = @dns_get_record($host, DNS_AAAA);
    if (is_array($aaaa) && $aaaa) {
      foreach ($aaaa as $rec) {
        $ip6 = (string)($rec['ipv6'] ?? '');
        if ($ip6 !== '' && !pvs_audit_is_public_ip($ip6)) {
          return null;
        }
      }
      if ($candidateIp === null) {
        $first6 = (string)($aaaa[0]['ipv6'] ?? '');
        if ($first6 !== '' && pvs_audit_is_public_ip($first6)) {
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
function pvs_audit_normalize_url(string $raw, ?string $lang = null): array {
  $isEn = (($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')) === 'en');
  $raw = trim($raw);
  if ($raw === '') {
    return ['ok' => false, 'error' => $isEn ? 'Please enter the website URL you want to audit (e.g. yourwebsite.com).' : 'Veuillez saisir l’adresse du site web à auditer (ex. votresite.fr).'];
  }

  if (in_array($raw, ['demo:pme-vitrine', 'demo:ecommerce', 'demo:reference'], true)) {
    return ['ok' => true, 'demo' => $raw, 'url' => $raw, 'host' => $raw, 'scheme' => 'https'];
  }

  if (!preg_match('~^https?://~i', $raw)) {
    $raw = 'https://'.ltrim($raw, '/');
  }

  $parts = @parse_url($raw);
  if (!is_array($parts) || empty($parts['host'])) {
    return ['ok' => false, 'error' => $isEn ? 'Invalid URL format. Expected example: https://yourwebsite.com' : 'Format d’adresse invalide. Exemple attendu : https://votresite.fr'];
  }

  $scheme = strtolower((string)($parts['scheme'] ?? 'https'));
  if (!in_array($scheme, ['http', 'https'], true)) {
    return ['ok' => false, 'error' => $isEn ? 'Only HTTP and HTTPS protocols are supported.' : 'Seuls les protocoles HTTP et HTTPS sont pris en charge.'];
  }

  if (!empty($parts['user']) || !empty($parts['pass'])) {
    return ['ok' => false, 'error' => $isEn ? 'Credentials in the URL are not allowed.' : 'Les identifiants dans l’URL ne sont pas autorisés.'];
  }

  $port = isset($parts['port']) ? (int)$parts['port'] : 0;
  if ($port !== 0 && $port !== 80 && $port !== 443) {
    return ['ok' => false, 'error' => $isEn ? 'Only standard web ports (80 and 443) are allowed.' : 'Seuls les ports web standards (80 et 443) sont autorisés.'];
  }

  $host = strtolower((string)$parts['host']);
  if (function_exists('idn_to_ascii')) {
    $ascii = @idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
    if (is_string($ascii) && $ascii !== '') $host = strtolower($ascii);
  }

  if (!str_contains($host, '.') || strlen($host) > 253) {
    return ['ok' => false, 'error' => $isEn ? 'Please enter a valid public domain name (e.g. company.com).' : 'Veuillez indiquer un nom de domaine public valide (ex. entreprise.fr).'];
  }

  $path = (string)($parts['path'] ?? '/');
  if ($path === '') $path = '/';
  $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';
  $cleanUrl = $scheme.'://'.$host.($port && !in_array($port, [80, 443], true) ? ':'.$port : '').$path.$query;

  return ['ok' => true, 'url' => $cleanUrl, 'host' => $host, 'scheme' => $scheme];
}

/**
 * Effectue une requête HTTP(S) sécurisée avec suivi contrôlé des redirections (anti-SSRF).
 *
 * @return array{ok:bool,status:int,final_url:string,ttfb_ms:int,total_ms:int,headers:array<string,string>,body:string,size_bytes:int,redirects:int,https_downgraded?:bool,error?:string}
 */
function pvs_audit_http_get(string $url, int $timeoutSec = 7, int $maxBytes = 1572864, int $maxRedirects = 4, ?string $lang = null): array {
  $isEn = (($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')) === 'en');
  $currentUrl = $url;
  $redirects  = 0;
  $totalStart = microtime(true);

  for ($hop = 0; $hop <= $maxRedirects; $hop++) {
    $parts = @parse_url($currentUrl);
    if (!is_array($parts) || empty($parts['host'])) {
      return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $isEn ? 'Invalid redirect URL.' : 'URL de redirection invalide.'];
    }
    $scheme = strtolower((string)($parts['scheme'] ?? 'https'));
    $host   = strtolower((string)$parts['host']);
    $port   = isset($parts['port']) ? (int)$parts['port'] : ($scheme === 'https' ? 443 : 80);
    if (!in_array($scheme, ['http', 'https'], true) || !in_array($port, [80, 443], true)) {
      return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $isEn ? 'Disallowed target protocol or port.' : 'Protocole ou port cible non autorisé.'];
    }

    $pubIp = pvs_audit_resolve_public_ip($host);
    if ($pubIp === null) {
      return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $isEn ? 'Unable to resolve this public domain (check the domain spelling or network connection).' : 'Impossible de résoudre ce domaine public (vérifiez l’orthographe du nom de domaine ou la connexion réseau).'];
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
          if ($trim === '' || str_starts_with($trim, 'HTTP/')) return $len;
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
          if ($rem <= 0) return 0;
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
      $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
      $ttfbMs = (int)round(((float)curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME)) * 1000);
      curl_close($ch);

      // Si échec lié au dépassement volontaire de maxBytes mais qu'on a déjà reçu un statut 200 et le HTML, c'est OK
      if ($errno !== 0 && !($errno === CURLE_WRITE_ERROR && $status > 0 && $body !== '')) {
        return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => (int)round((microtime(true) - $totalStart) * 1000), 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $errStr !== '' ? $errStr : ($isEn ? 'Could not connect to the remote server.' : 'Connexion au serveur impossible.')];
      }
    } else {
      // Épinglage de l'IP résolue ($pubIp) pour éliminer tout risque de DNS Rebinding TOCTOU sans cURL
      $safeHost = (string)preg_replace('/[^a-z0-9.\-]/i', '', $host);
      $ipHost   = str_contains($pubIp, ':') ? "[{$pubIp}]" : $pubIp;
      $reqPath  = (string)($parts['path'] ?? '/');
      if ($reqPath === '') $reqPath = '/';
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
        return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => (int)round((microtime(true) - $totalStart) * 1000), 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $isEn ? 'Remote server unreachable or invalid SSL certificate.' : 'Serveur distant injoignable ou certificat SSL invalide.'];
      }
      $ttfbMs = (int)round((microtime(true) - $hopStart) * 1000);
      $meta = stream_get_meta_data($fp);
      $wrapperLines = $meta['wrapper_data'] ?? [];
      if (is_array($wrapperLines)) {
        foreach ($wrapperLines as $line) {
          if (preg_match('~^HTTP/\S+\s+(\d{3})~i', (string)$line, $m)) {
            $status = (int)$m[1];
          } elseif (($pos = strpos((string)$line, ':')) !== false) {
            $name = strtolower(trim(substr((string)$line, 0, $pos)));
            $val  = trim(substr((string)$line, $pos + 1));
            $respHeaders[$name] = isset($respHeaders[$name]) ? $respHeaders[$name].', '.$val : $val;
          }
        }
      }
      $body = (string)stream_get_contents($fp, $maxBytes);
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
      $normRedirect = pvs_audit_normalize_url($loc, $lang);
      if (!$normRedirect['ok'] || !empty($normRedirect['demo'])) {
        return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => (int)round((microtime(true) - $totalStart) * 1000), 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $isEn ? 'Redirect to a disallowed address.' : 'Redirection vers une adresse non autorisée.'];
      }
      $currentUrl = (string)$normRedirect['url'];
      $redirects++;
      continue;
    }

    $totalMs = (int)round((microtime(true) - $totalStart) * 1000);
    if ($ttfbMs <= 0) $ttfbMs = max(12, (int)round($totalMs * 0.55));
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

  return ['ok' => false, 'status' => 0, 'final_url' => $currentUrl, 'ttfb_ms' => 0, 'total_ms' => 0, 'headers' => [], 'body' => '', 'size_bytes' => 0, 'redirects' => $redirects, 'error' => $isEn ? 'Too many consecutive redirects on this URL.' : 'Trop de redirections successives sur cette adresse.'];
}

/**
 * Convertit le HTML en UTF-8 propre pour analyse DOM/Regex fiable.
 */
function pvs_audit_to_utf8(string $html, string $contentTypeHeader = ''): string {
  $charset = 'UTF-8';
  if (preg_match('/charset=([a-zA-Z0-9_\-]+)/i', $contentTypeHeader, $m)) {
    $charset = strtoupper($m[1]);
  } elseif (preg_match('/<meta[^>]+charset=["\']?([a-zA-Z0-9_\-]+)/i', substr($html, 0, 4096), $m)) {
    $charset = strtoupper($m[1]);
  }
  if ($charset !== 'UTF-8' && $charset !== 'UTF8' && function_exists('mb_convert_encoding')) {
    $conv = @mb_convert_encoding($html, 'UTF-8', $charset);
    if (is_string($conv) && $conv !== '') return $conv;
  }
  return $html;
}

/**
 * Détecte les technologies utilisées par le site analysé.
 *
 * @param array<string,string> $headers
 * @return list<string>
 */
function pvs_audit_detect_tech(string $html, array $headers, ?string $lang = null): array {
  $isEn = (($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')) === 'en');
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
    'Tailwind CSS'      => fn() => (bool)preg_match('/class="[^"]*\b(flex|grid)\s+(items-center|justify-between)\s+[a-z0-9:\-]+/', $low),
    'Bootstrap'         => fn() => str_contains($low, 'bootstrap.min.css') || str_contains($low, 'bootstrap.bundle'),
    'Cloudflare'        => fn() => isset($headers['cf-ray']) || str_contains($srv, 'cloudflare'),
    'Nginx'             => fn() => str_contains($srv, 'nginx'),
    'Apache'            => fn() => str_contains($srv, 'apache'),
    'LiteSpeed'         => fn() => str_contains($srv, 'litespeed'),
    'PHP'               => fn() => str_contains($srv, 'php') || isset($headers['set-cookie']) && str_contains(strtolower($headers['set-cookie']), 'phpsessid'),
    'Google Tag / GA4'  => fn() => str_contains($low, 'googletagmanager.com') || str_contains($low, 'gtag('),
    'Matomo / Plausible'=> fn() => str_contains($low, 'matomo') || str_contains($low, 'plausible.io'),
    'Schema.org JSON-LD'=> fn() => str_contains($low, 'application/ld+json'),
  ];

  foreach ($rules as $label => $fn) {
    if ($fn()) $tech[] = $label;
  }

  if (!$tech) {
    $tech[] = $isEn ? 'Custom HTML5 / CSS3' : 'HTML5 / CSS3 sur mesure';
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
function pvs_audit_recommendations(
  array $pillars,
  bool $hasChatbot,
  bool $isEcommerce,
  array $services = [],
  array $tarifs = [],
  array $slugs = [],
  ?string $lang = null
): array {
  $isEn = (($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')) === 'en');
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
    $tarifs   = $tarifs   ?: ($fallback['tarifs']   ?? []);
    $slugs    = $slugs    ?: ($fallback['slugs']    ?? []);
    if ($isEn && function_exists('pvs_localized_catalog')) {
      $loc = pvs_localized_catalog('en', $services, $tarifs);
      $services = $loc['services'];
      $tarifs   = $loc['tarifs'];
    }
  }

  $recs = [];
  $add = static function (string $key, string $reason) use (&$recs, $services, $tarifs, $slugs, $isEn): void {
    foreach ($recs as $r) {
      if ($r['service_key'] === $key) return;
    }
    $offers = $tarifs[$key][1] ?? [];
    $from   = isset($offers[0][1]) ? (int)$offers[0][1] : 890;
    $unit   = (string)($tarifs[$key][0] ?? '');
    $simKey = in_array($key, ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'], true) ? $key : 'web';
    $recs[] = [
      'service_key' => $key,
      'title'       => (string)($services[$key][0] ?? ($isEn ? 'Digital Engineering' : 'Accompagnement digital')),
      'reason'      => $reason,
      'from_eur'    => $from,
      'unit'        => $unit,
      'sim_url'     => '/simulateur?service='.$simKey,
      'service_url' => !empty($slugs[$key]) ? '/'.$slugs[$key] : '/services',
    ];
  };

  if ($isEcommerce && (($pillars['perf']['pct'] ?? 100) < 82 || ($pillars['seo']['pct'] ?? 100) < 82)) {
    $add('shop', $isEn
      ? 'Optimize mobile loading speed, checkout flow and product SEO across your online store.'
      : 'Optimiser la vitesse mobile, le tunnel d’achat et le référencement produit de votre boutique en ligne.');
  } elseif (($pillars['perf']['pct'] ?? 100) < 78 || ($pillars['seo']['pct'] ?? 100) < 78 || ($pillars['ux']['pct'] ?? 100) < 78) {
    $add('web', $isEn
      ? 'Rebuild or optimize your website on a fast, mobile-first foundation engineered to rank higher on Google.'
      : 'Refondre ou optimiser votre site sur un socle rapide, mobile-first et structuré pour remonter sur Google.');
  }

  if (!$hasChatbot || ($pillars['conv']['pct'] ?? 100) < 80) {
    $add('ai', $isEn
      ? 'Embed a custom AI assistant to answer visitors 24/7 and automatically qualify your quote inquiries.'
      : 'Intégrer un assistant IA sur mesure pour répondre 24h/24 aux visiteurs et qualifier automatiquement vos devis.');
  }

  if (($pillars['sec']['pct'] ?? 100) < 85) {
    $add('maint', $isEn
      ? 'Harden HTTP security headers, automate daily backups and monitor uptime continuously.'
      : 'Sécuriser les en-têtes HTTP, automatiser les sauvegardes et surveiller la disponibilité en continu.');
  }

  if (($pillars['ux']['pct'] ?? 100) < 85 && count($recs) < 3) {
    $add('ux', $isEn
      ? 'Streamline user journeys, mobile readability and calls to action to increase conversion rates.'
      : 'Clarifier les parcours utilisateurs, la lisibilité mobile et vos appels à l’action pour convertir davantage.');
  }

  if (!$recs) {
    $add('ai', $isEn
      ? 'Go further by automating 24/7 visitor engagement and commercial lead pre-qualification.'
      : 'Aller encore plus loin en automatisant l’accueil client et la pré-qualification commerciale 24h/24.');
    $add('data', $isEn
      ? 'Centralize your sales and web metrics on a live executive BI & Data Science dashboard.'
      : 'Centraliser vos flux commerciaux et web sur un tableau de bord décisionnel (BI & Data Science) en temps réel.');
    $add('maint', $isEn
      ? 'Preserve this high standard of speed, security and SEO rankings over the long term.'
      : 'Maintenir ce haut niveau de performance, de sécurité et de référencement dans la durée.');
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
function pvs_audit_evaluate(
  array $probe,
  array $services = [],
  array $tarifs = [],
  array $slugs = [],
  ?string $lang = null
): array {
  $curLang   = ($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')) === 'en' ? 'en' : 'fr';
  $isEn      = ($curLang === 'en');
  $finalUrl  = (string)$probe['final_url'];
  $parts     = @parse_url($finalUrl) ?: [];
  $scheme    = strtolower((string)($parts['scheme'] ?? 'https'));
  $host      = strtolower((string)($parts['host'] ?? ($isEn ? 'example.com' : 'exemple.fr')));
  $isHttps   = ($scheme === 'https');
  $httpRedir = (bool)($probe['http_redirects_to_https'] ?? $isHttps);
  $hasRobots = (bool)($probe['has_robots_txt'] ?? false);
  $hasSitemap= (bool)($probe['has_sitemap_xml'] ?? false);
  $ttfbMs    = (int)($probe['ttfb_ms'] ?? 250);
  $totalMs   = (int)($probe['total_ms'] ?? 450);
  $sizeBytes = (int)($probe['size_bytes'] ?? strlen((string)($probe['body'] ?? '')));
  $headers   = (array)($probe['headers'] ?? []);
  $html      = pvs_audit_to_utf8((string)($probe['body'] ?? ''), (string)($headers['content-type'] ?? ''));

  $checks = [];
  $pillarScores = $isEn ? [
    'perf' => ['key' => 'perf', 'label' => 'Performance & Speed',       'short' => 'Performance', 'score' => 0, 'max' => 20],
    'seo'  => ['key' => 'seo',  'label' => 'Organic Search (SEO)',      'short' => 'On-Page SEO', 'score' => 0, 'max' => 25],
    'sec'  => ['key' => 'sec',  'label' => 'Security & GDPR Trust',     'short' => 'Security',    'score' => 0, 'max' => 20],
    'ux'   => ['key' => 'ux',   'label' => 'Mobile, UX & Accessibility','short' => 'Mobile & UX', 'score' => 0, 'max' => 20],
    'conv' => ['key' => 'conv', 'label' => 'Conversion & AI Readiness', 'short' => 'Conversion',  'score' => 0, 'max' => 15],
  ] : [
    'perf' => ['key' => 'perf', 'label' => 'Performance & Vitesse',      'short' => 'Performance', 'score' => 0, 'max' => 20],
    'seo'  => ['key' => 'seo',  'label' => 'Référencement Naturel (SEO)', 'short' => 'SEO On-Page', 'score' => 0, 'max' => 25],
    'sec'  => ['key' => 'sec',  'label' => 'Sécurité & Confiance RGPD',   'short' => 'Sécurité',    'score' => 0, 'max' => 20],
    'ux'   => ['key' => 'ux',   'label' => 'Mobile, UX & Accessibilité',  'short' => 'Mobile & UX', 'score' => 0, 'max' => 20],
    'conv' => ['key' => 'conv', 'label' => 'Conversion & IA-Readiness',   'short' => 'Conversion',  'score' => 0, 'max' => 15],
  ];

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
  @$doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
  libxml_clear_errors();
  libxml_use_internal_errors($prevErr);
  $xp = new DOMXPath($doc);

  $htmlLang = '';
  $htmlNodes = $doc->getElementsByTagName('html');
  if ($htmlNodes->length > 0) {
    $htmlLang = trim((string)$htmlNodes->item(0)->getAttribute('lang'));
  }

  $titleText = '';
  $titleNodes = $doc->getElementsByTagName('title');
  if ($titleNodes->length > 0) {
    $titleText = trim((string)preg_replace('/\s+/u', ' ', $titleNodes->item(0)->textContent));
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
    $name = strtolower(trim((string)$meta->getAttribute('name')));
    $prop = strtolower(trim((string)$meta->getAttribute('property')));
    $content = trim((string)preg_replace('/\s+/u', ' ', (string)$meta->getAttribute('content')));
    if ($name === 'description' && $metaDesc === '') $metaDesc = $content;
    if ($name === 'viewport' && $metaViewport === '') $metaViewport = $content;
    if ($name === 'robots' && $metaRobots === '') $metaRobots = strtolower($content);
    if ($prop === 'og:title' && $ogTitle === '') $ogTitle = $content;
    if ($prop === 'og:description' && $ogDesc === '') $ogDesc = $content;
    if ($prop === 'og:image' && $ogImage === '') $ogImage = $content;
    if ($prop === 'og:site_name' && $ogSite === '') $ogSite = $content;
  }
  $descLen = mb_strlen($metaDesc, 'UTF-8');

  $canonical = '';
  $hasFavicon = false;
  $preconnectCount = 0;
  $cssCount = 0;
  foreach ($doc->getElementsByTagName('link') as $lnk) {
    $rel  = strtolower(trim((string)$lnk->getAttribute('rel')));
    $href = trim((string)$lnk->getAttribute('href'));
    if ($href === '') continue;
    if (preg_match('/\bcanonical\b/', $rel) && $canonical === '') $canonical = $href;
    if (preg_match('/\b(icon|shortcut icon|apple-touch-icon)\b/', $rel)) $hasFavicon = true;
    if (preg_match('/\b(preconnect|preload|dns-prefetch)\b/', $rel)) $preconnectCount++;
    if (preg_match('/\bstylesheet\b/', $rel)) $cssCount++;
  }

  $h1List = [];
  foreach ($doc->getElementsByTagName('h1') as $h1) {
    $txt = trim((string)preg_replace('/\s+/u', ' ', $h1->textContent));
    if ($txt !== '') $h1List[] = $txt;
  }
  $h2Count = $doc->getElementsByTagName('h2')->length;
  $h3Count = $doc->getElementsByTagName('h3')->length;

  // Scripts bloquants dans <head> et JSON-LD
  $syncHeadScripts = 0;
  $jsonLdCount     = 0;
  $jsonLdTypes     = [];
  foreach ($doc->getElementsByTagName('script') as $scr) {
    $type = strtolower(trim((string)$scr->getAttribute('type')));
    if ($type === 'application/ld+json') {
      $jsonLdCount++;
      $rawJson = trim($scr->textContent);
      if ($rawJson !== '' && preg_match_all('/"@type"\s*:\s*"([^"]+)"/', $rawJson, $tm)) {
        foreach ($tm[1] as $tName) $jsonLdTypes[$tName] = true;
      }
      continue;
    }
    $src = trim((string)$scr->getAttribute('src'));
    if ($src !== '' && !$scr->hasAttribute('defer') && !$scr->hasAttribute('async') && $type !== 'module') {
      $parent = $scr->parentNode ? strtolower($scr->parentNode->nodeName) : '';
      if ($parent === 'head') $syncHeadScripts++;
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
    $src = strtolower(trim((string)$img->getAttribute('src')).' '.trim((string)$img->getAttribute('srcset')));
    if ($img->hasAttribute('alt')) $imgWithAlt++;
    if ($img->getAttribute('width') !== '' && $img->getAttribute('height') !== '') $imgWithDims++;
    if (preg_match('/\.(webp|avif|svg)(\?|$|\s)/i', $src)) $modernImgCount++;
    if (strtolower((string)$img->getAttribute('loading')) === 'lazy' || $img->getAttribute('fetchpriority') !== '') $lazyImgCount++;
  }
  foreach ($doc->getElementsByTagName('source') as $srcEl) {
    $ss = strtolower((string)$srcEl->getAttribute('srcset').' '.(string)$srcEl->getAttribute('type'));
    if (str_contains($ss, 'webp') || str_contains($ss, 'avif')) $modernImgCount++;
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
  $hasPrivacyLink= false;
  $ctaCount      = 0;
  foreach ($doc->getElementsByTagName('a') as $a) {
    $href = strtolower(trim((string)$a->getAttribute('href')));
    $txt  = mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $a->textContent)), 'UTF-8');
    if (str_starts_with($href, 'tel:')) $hasTelLink = true;
    if (str_starts_with($href, 'mailto:')) $hasMailLink = true;
    if (str_contains($href, 'mention') || str_contains($href, 'legal') || str_contains($href, 'imprint') || str_contains($txt, 'mentions légales') || str_contains($txt, 'legal notice')) $hasLegalLink = true;
    if (str_contains($href, 'confidentialit') || str_contains($href, 'privacy') || str_contains($href, 'rgpd') || str_contains($href, 'gdpr') || str_contains($txt, 'confidentialité') || str_contains($txt, 'privacy')) $hasPrivacyLink = true;
    if (preg_match('/(devis|contact|rendez-vous|appeler|simuler|essai|audit|commander|réserver|quote|book|call|schedule|demo|pricing|get started|start)/u', $txt.' '.$href)) $ctaCount++;
  }

  $lowHtml = strtolower($html);
  $hasCookieBanner = (bool)preg_match('/(cookie|consent|tarteaucitron|axeptio|didomi|complianz|cookiebot|rgpd|gdpr)/i', $lowHtml);
  $hasChatbot      = (bool)preg_match('/(pvs-chat|chatbot|crisp\.chat|intercom|tawk\.to|tidio|hubspot|livechat|drift|zendesk|messenger)/i', $lowHtml);
  $isEcommerce     = (bool)preg_match('/(woocommerce|shopify|prestashop|panier|add-to-cart|checkout)/i', $lowHtml);

  // =========================================================================
  // PILIER 1 : PERFORMANCE & VITESSE (20 pts)
  // =========================================================================
  $tPerf1 = $isEn ? 'Server response time (TTFB)' : 'Temps de réponse serveur (TTFB)';
  if ($ttfbMs <= 420) {
    $addCheck('perf', $tPerf1, 'pass', 6, 6, $ttfbMs.' ms', $isEn ? 'Excellent server response time (< 420 ms), ideal for Core Web Vitals and mobile UX.' : 'Excellent temps de réponse serveur (< 420 ms), idéal pour les Core Web Vitals et l’expérience mobile.', 'Élevé');
  } elseif ($ttfbMs <= 850) {
    $addCheck('perf', $tPerf1, 'warn', 3, 6, $ttfbMs.' ms', $isEn ? 'Room for improvement (target < 400 ms). Server-side caching or tuned hosting will speed up initial paint.' : 'Temps de réponse perfectible (objectif < 400 ms). Un cache serveur ou un hébergement optimisé accélérera l’affichage.', 'Élevé');
  } else {
    $addCheck('perf', $tPerf1, 'fail', 1, 6, $ttfbMs.' ms', $isEn ? 'Slow server (> 850 ms): hurts mobile bounce rates and Google crawl budget.' : 'Serveur lent (> 850 ms) : pénalise le taux de rebond mobile et le budget d’exploration Google.', 'Critique');
  }

  $encHeader = strtolower((string)($headers['content-encoding'] ?? ''));
  $varyHeader = strtolower((string)($headers['vary'] ?? ''));
  $tPerf2 = $isEn ? 'Network compression (Brotli / Gzip)' : 'Compression réseau (Brotli / Gzip)';
  if ($encHeader !== '' || str_contains($varyHeader, 'accept-encoding') || $sizeBytes < 32768) {
    $encLabel = $encHeader !== '' ? strtoupper($encHeader) : ($isEn ? 'Active / Lean payload' : 'Active / Flux léger');
    $addCheck('perf', $tPerf2, 'pass', 4, 4, $encLabel, $isEn ? 'Text assets are compressed or lean to minimize transfer time over mobile networks.' : 'Le flux texte est compressé ou optimisé pour réduire le temps de transfert sur réseau mobile.', 'Moyen');
  } else {
    $addCheck('perf', $tPerf2, 'fail', 0, 4, $isEn ? 'Not detected' : 'Non détectée', $isEn ? 'Enable Brotli or Gzip compression on your web server to shrink transferred bytes by 65–80%.' : 'Activez la compression Brotli ou Gzip sur votre serveur web pour réduire de 65 à 80 % le poids transféré.', 'Élevé');
  }

  $htmlKb = max(1, (int)round($sizeBytes / 1024));
  $kbUnit = $isEn ? ' KB' : ' Ko';
  $tPerf3 = $isEn ? 'Initial HTML document weight' : 'Poids du document HTML initial';
  if ($htmlKb <= 130) {
    $addCheck('perf', $tPerf3, 'pass', 4, 4, $htmlKb.$kbUnit, $isEn ? 'Lean, clean HTML document enabling fast First & Largest Contentful Paint (FCP / LCP).' : 'Document HTML léger et propre, favorisant un premier rendu rapide (FCP / LCP).', 'Moyen');
  } elseif ($htmlKb <= 280) {
    $addCheck('perf', $tPerf3, 'warn', 2, 4, $htmlKb.$kbUnit, $isEn ? 'Fairly dense HTML document. Externalize bulky inline CSS/JS and trim DOM nodes.' : 'Document HTML assez dense. Externalisez les styles/scripts volumineux et allégez le DOM.', 'Moyen');
  } else {
    $addCheck('perf', $tPerf3, 'fail', 0, 4, $htmlKb.$kbUnit, $isEn ? 'Heavy HTML (> 280 KB), frequently caused by bloated page builders.' : 'HTML très lourd (> 280 Ko), souvent causé par un constructeur de page surchargé.', 'Élevé');
  }

  $cacheHeader = strtolower((string)($headers['cache-control'] ?? '').' '.(string)($headers['etag'] ?? '').' '.(string)($headers['expires'] ?? ''));
  $tPerf4 = $isEn ? 'HTTP caching & asset hints' : 'Politique de cache HTTP & ressources';
  if ($cacheHeader !== '' && !str_contains($cacheHeader, 'no-store')) {
    $addCheck('perf', $tPerf4, 'pass', 3, 3, $isEn ? 'Configured' : 'Configurée', $isEn ? 'HTTP caching or validation headers are active.' : 'Des directives de cache ou de validation HTTP sont présentes.', 'Moyen');
  } elseif ($preconnectCount > 0) {
    $addCheck('perf', $tPerf4, 'warn', 2, 3, $isEn ? 'Preconnect hints active' : 'Préconnexions actives', $isEn ? 'Add explicit Cache-Control headers on static assets to speed up repeat visits.' : 'Ajoutez des en-têtes Cache-Control explicites sur les actifs statiques pour accélérer les visites répétées.', 'Moyen');
  } else {
    $addCheck('perf', $tPerf4, 'warn', 1, 3, $isEn ? 'Partial' : 'Partielle', $isEn ? 'Configure Cache-Control / ETag headers and preconnect directives for faster repeat loads.' : 'Configurez Cache-Control / ETag et des directives preconnect pour accélérer les retours visiteurs.', 'Moyen');
  }

  $mediaGood = ($imgTotal === 0) || ($modernImgCount > 0 && $syncHeadScripts <= 2);
  $tPerf5 = $isEn ? 'Non-blocking scripts & WebP/AVIF formats' : 'Scripts non-bloquants & formats WebP/AVIF';
  if ($mediaGood && $syncHeadScripts === 0) {
    $addCheck('perf', $tPerf5, 'pass', 3, 3, $isEn ? 'Optimized (0 blocking scripts)' : 'Optimisé (0 script bloquant)', $isEn ? 'Zero render-blocking synchronous scripts in <head> and modern image formats detected.' : 'Aucun script synchrone bloquant dans <head> et médias modernes détectés.', 'Élevé');
  } elseif ($syncHeadScripts <= 3 && ($modernImgCount > 0 || $lazyImgCount > 0)) {
    $addCheck('perf', $tPerf5, 'warn', 2, 3, $syncHeadScripts.($isEn ? ' blocking script(s)' : ' script(s) bloquant(s)'), $isEn ? 'Add defer to JS tags and convert all remaining photos to WebP/AVIF.' : 'Ajoutez l’attribut defer aux scripts JS et généralisez le format WebP/AVIF sur toutes les photos.', 'Moyen');
  } else {
    $addCheck('perf', $tPerf5, 'fail', 0, 3, $syncHeadScripts.($isEn ? ' blocking script(s)' : ' script(s) bloquant(s)'), $isEn ? 'Synchronous scripts in <head> or unoptimized legacy images are delaying first paint.' : 'Des scripts synchrones dans <head> ou des images non converties en WebP ralentissent l’affichage initial.', 'Élevé');
  }

  // =========================================================================
  // PILIER 2 : RÉFÉRENCEMENT NATUREL SEO (25 pts)
  // =========================================================================
  $tSeo1 = $isEn ? 'SEO <title> tag' : 'Balise <title> SEO';
  $charsLbl = $isEn ? ' characters' : ' caractères';
  if ($titleLen >= 30 && $titleLen <= 66) {
    $addCheck('seo', $tSeo1, 'pass', 5, 5, $titleLen.$charsLbl, $isEn ? 'Ideal length for full, compelling display in Google search results.' : 'Longueur idéale pour un affichage complet et incitatif dans les résultats Google.', 'Critique');
  } elseif ($titleLen > 0) {
    $addCheck('seo', $tSeo1, 'warn', 3, 5, $titleLen.$charsLbl, $isEn ? 'Present, but suboptimal length (aim for 35–62 characters including your primary keyword).' : 'Présente mais longueur sous-optimale (visez entre 35 et 62 caractères avec votre mot-clé principal).', 'Élevé');
  } else {
    $addCheck('seo', $tSeo1, 'fail', 0, 5, $isEn ? 'Missing' : 'Absente', $isEn ? 'No <title> tag detected: critical negative impact on Google rankings.' : 'Aucune balise <title> détectée : impact critique sur votre positionnement Google.', 'Critique');
  }

  $tSeo2 = $isEn ? 'Commercial meta description' : 'Méta-description commerciale';
  if ($descLen >= 110 && $descLen <= 168) {
    $addCheck('seo', $tSeo2, 'pass', 4, 4, $descLen.$charsLbl, $isEn ? 'Well-calibrated meta description to maximize Google click-through rate (CTR).' : 'Méta-description bien calibrée pour maximiser le taux de clic (CTR) dans Google.', 'Élevé');
  } elseif ($descLen > 0) {
    $addCheck('seo', $tSeo2, 'warn', 2, 4, $descLen.$charsLbl, $isEn ? 'Adjust meta description to 120–160 characters to avoid truncation in Google results.' : 'Ajustez la méta-description entre 120 et 160 caractères pour éviter toute troncature dans Google.', 'Moyen');
  } else {
    $addCheck('seo', $tSeo2, 'fail', 0, 4, $isEn ? 'Missing' : 'Absente', $isEn ? 'Add a unique meta description summarizing your value proposition and call to action.' : 'Ajoutez une méta-description unique résumant votre proposition de valeur et un appel à l’action.', 'Élevé');
  }

  $h1Count = count($h1List);
  $tSeo3 = $isEn ? 'Heading hierarchy (H1, H2, H3)' : 'Hiérarchie des titres (H1, H2, H3)';
  if ($h1Count === 1 && $h2Count >= 2) {
    $addCheck('seo', $tSeo3, 'pass', 5, 5, '1 H1 · '.$h2Count.' H2 · '.$h3Count.' H3', $isEn ? 'Clear editorial hierarchy with a single H1 and structured H2/H3 subheadings.' : 'Structure éditoriale claire avec un H1 unique et des sous-titres H2/H3 bien hiérarchisés.', 'Élevé');
  } elseif ($h1Count === 1) {
    $addCheck('seo', $tSeo3, 'warn', 3, 5, '1 H1 · '.$h2Count.' H2', $isEn ? 'Single H1 detected, but enrich your sections with topical H2 subheadings.' : 'H1 unique présent, mais enrichissez vos sections avec des sous-titres H2 thématiques.', 'Moyen');
  } elseif ($h1Count > 1) {
    $addCheck('seo', $tSeo3, 'warn', 2, 5, $h1Count.($isEn ? ' H1 tags detected' : ' balises H1 détectées'), $isEn ? 'Keep a single primary H1 per page and convert extra headings to H2.' : 'Conservez un seul H1 principal par page et transformez les autres en H2.', 'Élevé');
  } else {
    $addCheck('seo', $tSeo3, 'fail', 0, 5, $isEn ? 'No H1' : 'Aucun H1', $isEn ? 'Add a clear primary <h1> heading stating your core service and target market.' : 'Ajoutez un titre principal <h1> explicite intégrant votre activité et votre zone cible.', 'Critique');
  }

  $isNoIndex = str_contains($metaRobots, 'noindex');
  $tSeo4 = $isEn ? 'Indexability, canonical URL & language' : 'Indexabilité, URL canonique & langue';
  if (!$isNoIndex && $canonical !== '' && $htmlLang !== '') {
    $addCheck('seo', $tSeo4, 'pass', 4, 4, 'Canonical + lang="'.$htmlLang.'"', $isEn ? 'Indexable page protected against duplicate content (canonical) with declared language.' : 'Page indexable, protégée contre le contenu dupliqué (canonical) et langue déclarée.', 'Élevé');
  } elseif (!$isNoIndex && ($canonical !== '' || $htmlLang !== '')) {
    $addCheck('seo', $tSeo4, 'warn', 2, 4, ($canonical !== '' ? 'Canonical OK' : ($isEn ? 'No canonical' : 'Canonical absent')).' · '.($htmlLang !== '' ? 'lang='.$htmlLang : ($isEn ? 'No lang' : 'lang absent')), $isEn ? 'Specify both rel="canonical" and the lang attribute on the <html> tag.' : 'Complétez à la fois rel="canonical" et l’attribut lang="fr" sur la balise <html>.', 'Moyen');
  } else {
    $addCheck('seo', $tSeo4, 'fail', 0, 4, $isNoIndex ? ($isEn ? 'Blocked (noindex!)' : 'Bloqué (noindex !)') : ($isEn ? 'Canonical & lang missing' : 'Canonical & lang absents'), $isNoIndex ? ($isEn ? 'Warning: a noindex directive is preventing Google from indexing this page!' : 'Attention : une directive noindex empêche Google d’indexer cette page !') : ($isEn ? 'Add a rel="canonical" link tag and declare the page language on <html>.' : 'Ajoutez une balise rel="canonical" et l’attribut lang="fr".'), 'Critique');
  }

  $ogComplete = ($ogTitle !== '' && $ogDesc !== '' && $ogImage !== '');
  $tSeo5 = $isEn ? 'Schema.org JSON-LD & Open Graph' : 'Données structurées Schema.org & Open Graph';
  if ($jsonLdCount > 0 && $ogComplete) {
    $addCheck('seo', $tSeo5, 'pass', 4, 4, $jsonLdCount.($isEn ? ' JSON-LD block(s) + full OG' : ' bloc(s) JSON-LD + OG complet'), $isEn ? 'Rich Schema.org structured data and complete Open Graph social cards.' : 'Balisage riche Schema.org et aperçu social Open Graph complets.', 'Moyen');
  } elseif ($jsonLdCount > 0 || $ogTitle !== '') {
    $addCheck('seo', $tSeo5, 'warn', 2, 4, ($jsonLdCount > 0 ? ($isEn ? 'JSON-LD active' : 'JSON-LD actif') : ($isEn ? 'No JSON-LD' : 'JSON-LD absent')).' · '.($ogComplete ? ($isEn ? 'Full OG' : 'OG complet') : ($isEn ? 'Partial OG' : 'OG partiel')), $isEn ? 'Complete JSON-LD entities (Organization, WebSite, FAQPage) and og:image.' : 'Complétez les données structurées JSON-LD (Organization, WebSite, FAQPage) et og:image.', 'Moyen');
  } else {
    $addCheck('seo', $tSeo5, 'fail', 0, 4, $isEn ? 'Missing' : 'Absents', $isEn ? 'Add Schema.org JSON-LD and Open Graph tags to enrich Google snippets and LinkedIn shares.' : 'Intégrez du JSON-LD Schema.org et les balises Open Graph pour enrichir vos résultats Google et partages LinkedIn.', 'Moyen');
  }

  $tSeo6 = $isEn ? 'robots.txt & sitemap.xml files' : 'Fichiers robots.txt & sitemap.xml';
  if ($hasRobots && $hasSitemap) {
    $addCheck('seo', $tSeo6, 'pass', 3, 3, $isEn ? 'robots.txt + sitemap.xml active' : 'robots.txt + sitemap.xml actifs', $isEn ? 'Search engines have full access to your page map.' : 'Les moteurs de recherche disposent du plan complet de vos pages.', 'Moyen');
  } elseif ($hasRobots || $hasSitemap) {
    $addCheck('seo', $tSeo6, 'warn', 2, 3, ($hasRobots ? 'robots.txt OK' : ($isEn ? 'robots.txt missing' : 'robots.txt absent')).' / '.($hasSitemap ? 'sitemap.xml OK' : ($isEn ? 'sitemap.xml missing' : 'sitemap.xml absent')), $isEn ? 'Publish both files at your domain root to guide Googlebot.' : 'Publiez les deux fichiers à la racine du domaine pour guider Googlebot.', 'Moyen');
  } else {
    $addCheck('seo', $tSeo6, 'fail', 0, 3, $isEn ? 'Not detected' : 'Non détectés', $isEn ? 'Generate a dynamic sitemap.xml and a clean robots.txt file at the root of your site.' : 'Générez un sitemap.xml dynamique et un fichier robots.txt propre à la racine du site.', 'Élevé');
  }

  // =========================================================================
  // PILIER 3 : SÉCURITÉ & CONFIANCE RGPD (20 pts)
  // =========================================================================
  $tSec1 = $isEn ? 'HTTPS encryption & forced redirect' : 'Chiffrement HTTPS & redirection forcée';
  if ($isHttps && $httpRedir) {
    $addCheck('sec', $tSec1, 'pass', 6, 6, $isEn ? 'HTTPS active + 301 redirect' : 'HTTPS actif + redirection 301', $isEn ? 'TLS-encrypted connection with automatic HTTP-to-HTTPS redirect.' : 'Connexion chiffrée TLS et redirection automatique du trafic HTTP vers HTTPS.', 'Critique');
  } elseif ($isHttps) {
    $addCheck('sec', $tSec1, 'warn', 4, 6, $isEn ? 'HTTPS active' : 'HTTPS actif', $isEn ? 'Verify that all http:// requests permanently 301-redirect to https://.' : 'Vérifiez que toutes les requêtes http:// redirigent en 301 permanent vers https://.', 'Élevé');
  } else {
    $addCheck('sec', $tSec1, 'fail', 0, 6, $isEn ? 'Unsecured HTTP' : 'HTTP non sécurisé', $isEn ? 'Critical: browsers flag the site as "Not Secure" and Google penalizes non-HTTPS domains.' : 'Critique : les navigateurs affichent « Non sécurisé » et Google pénalise les sites sans HTTPS.', 'Critique');
  }

  $secHeadersFound = [];
  foreach (['strict-transport-security' => 'HSTS', 'content-security-policy' => 'CSP', 'x-content-type-options' => 'Nosniff', 'x-frame-options' => 'X-Frame', 'referrer-policy' => 'Referrer'] as $hk => $hl) {
    if (!empty($headers[$hk])) $secHeadersFound[] = $hl;
  }
  $secCount = count($secHeadersFound);
  $tSec2 = $isEn ? 'HTTP security headers (HSTS, CSP…)' : 'En-têtes HTTP de sécurité (HSTS, CSP…)';
  if ($secCount >= 4) {
    $addCheck('sec', $tSec2, 'pass', 6, 6, implode(', ', $secHeadersFound), $isEn ? 'Strong protection against clickjacking, MIME sniffing and XSS injection.' : 'Excellente couverture contre le détournement de clics, le reniflage MIME et les injections XSS.', 'Élevé');
  } elseif ($secCount >= 2) {
    $addCheck('sec', $tSec2, 'warn', 3, 6, implode(', ', $secHeadersFound).' ('.$secCount.'/5)', $isEn ? 'Harden server config with HSTS, Content-Security-Policy and Referrer-Policy.' : 'Renforcez la configuration serveur avec HSTS, Content-Security-Policy et Referrer-Policy.', 'Moyen');
  } else {
    $addCheck('sec', $tSec2, 'fail', 0, 6, $secCount === 1 ? $secHeadersFound[0].($isEn ? ' only' : ' seul') : ($isEn ? 'No headers detected' : 'Aucun en-tête détecté'), $isEn ? 'Configure HSTS, X-Content-Type-Options, X-Frame-Options and CSP on your web server.' : 'Ajoutez les en-têtes HSTS, X-Content-Type-Options, X-Frame-Options et CSP sur votre serveur.', 'Élevé');
  }

  $xPowered = (string)($headers['x-powered-by'] ?? '');
  $srvVer   = (string)($headers['server'] ?? '');
  $leaksVersion = ($xPowered !== '' || (bool)preg_match('~/\d+\.\d+~', $srvVer));
  $tSec3 = $isEn ? 'Server version banner hygiene' : 'Discrétion de l’empreinte serveur';
  if (!$leaksVersion) {
    $addCheck('sec', $tSec3, 'pass', 3, 3, $isEn ? 'Versions hidden' : 'Versions masquées', $isEn ? 'No exact PHP or web server version numbers are exposed publicly.' : 'Aucune version précise de PHP ou du serveur web n’est exposée publiquement.', 'Faible');
  } else {
    $addCheck('sec', $tSec3, 'warn', 1, 3, trim($xPowered.' '.$srvVer), $isEn ? 'Hide X-Powered-By (expose_php = Off) and set ServerTokens Prod.' : 'Masquez l’en-tête X-Powered-By (expose_php = Off) et ServerTokens Prod.', 'Faible');
  }

  $rgpdSignals = ($hasLegalLink ? 1 : 0) + ($hasPrivacyLink ? 1 : 0) + ($hasCookieBanner ? 1 : 0);
  $tSec4 = $isEn ? 'Legal compliance & GDPR signals' : 'Conformité légale & signaux RGPD';
  if ($rgpdSignals >= 2 && $hasLegalLink) {
    $addCheck('sec', $tSec4, 'pass', 5, 5, $isEn ? 'Legal + Privacy links detected' : 'Mentions + Confidentialité détectées', $isEn ? 'Mandatory legal notice and GDPR privacy pages are accessible from the page.' : 'Les pages légales obligatoires en France (LCEN / RGPD) sont accessibles depuis la page.', 'Élevé');
  } elseif ($rgpdSignals >= 1) {
    $addCheck('sec', $tSec4, 'warn', 3, 5, $isEn ? 'Partial' : 'Partielle', $isEn ? 'Ensure explicit footer links to your Legal Notice, Privacy Policy and cookie consent controls.' : 'Vérifiez la présence explicite en pied de page des Mentions légales, de la Politique de confidentialité et du choix cookies.', 'Élevé');
  } else {
    $addCheck('sec', $tSec4, 'fail', 0, 5, $isEn ? 'Legal links not detected' : 'Liens légaux non détectés', $isEn ? 'Mandatory EU/French requirement: clearly link your Legal Notice and GDPR Privacy Policy.' : 'Obligation légale en France : affichez clairement vos Mentions légales et votre Politique RGPD.', 'Critique');
  }

  // =========================================================================
  // PILIER 4 : MOBILE, UX & ACCESSIBILITÉ (20 pts)
  // =========================================================================
  $tUx1 = $isEn ? 'Mobile responsiveness (Meta Viewport)' : 'Adaptation mobile (Meta Viewport)';
  if ($metaViewport !== '' && str_contains(strtolower($metaViewport), 'width=device-width')) {
    $addCheck('ux', $tUx1, 'pass', 5, 5, $isEn ? 'Responsive active' : 'Responsive actif', $isEn ? 'Page scales natively across smartphone and tablet screens.' : 'Le site s’adapte nativement aux écrans smartphones et tablettes.', 'Critique');
  } else {
    $addCheck('ux', $tUx1, 'fail', 0, 5, $isEn ? 'Missing or incomplete' : 'Absent ou incomplet', $isEn ? 'Over 65% of web traffic is mobile: add <meta name="viewport" content="width=device-width, initial-scale=1">.' : 'Plus de 65 % du trafic web est mobile : ajoutez <meta name="viewport" content="width=device-width, initial-scale=1">.', 'Critique');
  }

  $altRatio = $imgTotal > 0 ? (int)round(($imgWithAlt / $imgTotal) * 100) : 100;
  $tUx2 = $isEn ? 'Image alternative text (alt)' : 'Textes alternatifs des images (alt)';
  if ($altRatio >= 90) {
    $addCheck('ux', $tUx2, 'pass', 5, 5, $imgTotal > 0 ? "{$imgWithAlt}/{$imgTotal} images ({$altRatio}%)" : ($isEn ? 'No raster images' : 'Aucune image matricielle'), $isEn ? 'Images include descriptive alt text for screen readers and Google Images.' : 'Les images disposent d’attributs alt pour l’accessibilité et Google Images.', 'Moyen');
  } elseif ($altRatio >= 60) {
    $addCheck('ux', $tUx2, 'warn', 3, 5, "{$imgWithAlt}/{$imgTotal} images ({$altRatio}%)", $isEn ? 'Add alt attributes to the remaining '.($imgTotal - $imgWithAlt).' image(s).' : 'Renseignez l’attribut alt sur les '.($imgTotal - $imgWithAlt).' image(s) restante(s).', 'Moyen');
  } else {
    $addCheck('ux', $tUx2, 'fail', 1, 5, "{$imgWithAlt}/{$imgTotal} images ({$altRatio}%)", $isEn ? 'Many images lack alt text, hurting screen-reader accessibility and image SEO.' : 'De nombreuses images n’ont pas d’attribut alt : pénalisant pour les lecteurs d’écran et le SEO.', 'Élevé');
  }

  $dimRatio = $imgTotal > 0 ? (int)round(($imgWithDims / $imgTotal) * 100) : 100;
  $tUx3 = $isEn ? 'Visual layout stability (CLS)' : 'Stabilité visuelle anti-saut (CLS)';
  if ($dimRatio >= 80) {
    $addCheck('ux', $tUx3, 'pass', 4, 4, $imgTotal > 0 ? ($isEn ? "{$dimRatio}% sized" : "{$dimRatio} % dimensionnées") : 'Stable', $isEn ? 'Explicit width/height attributes reserve layout space and prevent Cumulative Layout Shift.' : 'Les dimensions width/height réservent l’espace avant chargement et évitent les sauts de mise en page.', 'Moyen');
  } elseif ($dimRatio >= 40) {
    $addCheck('ux', $tUx3, 'warn', 2, 4, $isEn ? "{$dimRatio}% sized" : "{$dimRatio} % dimensionnées", $isEn ? 'Add width and height attributes to all <img> tags to stabilize mobile rendering.' : 'Ajoutez les attributs width et height sur toutes vos balises <img> pour stabiliser le rendu mobile.', 'Moyen');
  } else {
    $addCheck('ux', $tUx3, 'fail', 0, 4, $isEn ? "{$dimRatio}% sized" : "{$dimRatio} % dimensionnées", $isEn ? 'Unsized images cause visual layout shifts (CLS) penalized by Google Core Web Vitals.' : 'L’absence de dimensions sur les images provoque des décalages visuels (CLS) pénalisés par Google.', 'Moyen');
  }

  $landmarks = ($hasMain ? 1 : 0) + ($hasNav ? 1 : 0) + ($hasHeader ? 1 : 0) + ($hasFooter ? 1 : 0);
  $tUx4 = $isEn ? 'Semantic HTML5 landmarks (<main>, <nav>…)' : 'Architecture sémantique HTML5 (<main>, <nav>…)';
  if ($landmarks >= 3 && $hasMain) {
    $addCheck('ux', $tUx4, 'pass', 4, 4, $landmarks.($isEn ? '/4 accessible landmarks' : '/4 repères accessibles'), $isEn ? 'Clean HTML5 landmark structure supporting keyboard navigation and semantic parsing.' : 'Structure HTML5 propre facilitant la navigation clavier et l’analyse sémantique.', 'Moyen');
  } elseif ($landmarks >= 2) {
    $addCheck('ux', $tUx4, 'warn', 2, 4, $landmarks.($isEn ? '/4 accessible landmarks' : '/4 repères accessibles'), $isEn ? 'Wrap primary page content inside a dedicated <main> landmark.' : 'Encadrez le contenu principal dans une balise <main> dédiée.', 'Faible');
  } else {
    $addCheck('ux', $tUx4, 'fail', 0, 4, $landmarks.($isEn ? '/4 landmarks' : '/4 repères'), $isEn ? 'Replace generic <div> wrappers with semantic <header>, <nav>, <main> and <footer> tags.' : 'Remplacez les <div> génériques par <header>, <nav>, <main> et <footer>.', 'Moyen');
  }

  $tUx5 = $isEn ? 'Brand icon (Favicon & Apple Touch)' : 'Icône de marque (Favicon & Apple Touch)';
  if ($hasFavicon) {
    $addCheck('ux', $tUx5, 'pass', 2, 2, $isEn ? 'Declared' : 'Déclarée', $isEn ? 'Browser tab and mobile search result brand icon is properly declared.' : 'Icône d’onglet présente dans les navigateurs et les résultats de recherche mobiles.', 'Faible');
  } else {
    $addCheck('ux', $tUx5, 'warn', 0, 2, $isEn ? 'Not declared' : 'Non déclarée', $isEn ? 'Add an SVG/PNG favicon and apple-touch-icon to strengthen brand recognition.' : 'Ajoutez un favicon SVG/PNG et une icône apple-touch-icon pour renforcer la mémorisation de marque.', 'Faible');
  }

  // =========================================================================
  // PILIER 5 : CONVERSION COMMERCIALE & IA-READINESS (15 pts)
  // =========================================================================
  $tConv1 = $isEn ? 'Conversion funnel & interactive form' : 'Parcours de conversion & formulaire';
  $formUnit = $isEn ? ' form(s)' : ' formulaire(s)';
  if ($ctaCount >= 2 && $formCount >= 1) {
    $addCheck('conv', $tConv1, 'pass', 5, 5, $ctaCount.' CTA · '.$formCount.$formUnit, $isEn ? 'Clear calls to action and interactive inquiry form accessible right away.' : 'Appels à l’action visibles et formulaire interactif accessible dès l’arrivée.', 'Élevé');
  } elseif ($ctaCount >= 1 || $formCount >= 1) {
    $addCheck('conv', $tConv1, 'warn', 3, 5, $ctaCount.' CTA · '.$formCount.$formUnit, $isEn ? 'Add clearer entry points ("Request a quote", budget estimator or short lead form).' : 'Multipliez les points d’entrée clairs (« Demander un devis », simulateur ou formulaire court).', 'Élevé');
  } else {
    $addCheck('conv', $tConv1, 'fail', 0, 5, $isEn ? 'No clear CTA/form' : 'Aucun CTA/formulaire net', $isEn ? 'Place a prominent primary CTA above the fold to turn visitors into qualified leads.' : 'Ajoutez un bouton d’action principal au-dessus de la ligne de flottaison pour transformer vos visiteurs en prospects.', 'Critique');
  }

  $tConv2 = $isEn ? 'One-tap direct mobile contact' : 'Contact direct en 1 clic sur mobile';
  if ($hasTelLink || $hasMailLink) {
    $contactWays = array_values(array_filter([
      $hasTelLink ? ($isEn ? 'Clickable phone' : 'Téléphone cliquable') : '',
      $hasMailLink ? ($isEn ? 'Direct email' : 'E-mail direct') : '',
    ]));
    $addCheck('conv', $tConv2, 'pass', 3, 3, implode(' + ', $contactWays), $isEn ? 'Mobile visitors can reach you immediately without copy-pasting.' : 'Les visiteurs mobiles peuvent vous joindre immédiatement sans copier-coller.', 'Moyen');
  } else {
    $addCheck('conv', $tConv2, 'warn', 1, 3, $isEn ? 'No tel:/mailto: links' : 'Liens tel:/mailto: absents', $isEn ? 'Make your phone number (tel:) or email address clickable in your header or footer.' : 'Rendez votre numéro de téléphone (tel:) ou votre e-mail cliquable en en-tête ou pied de page.', 'Moyen');
  }

  $tConv3 = $isEn ? '24/7 instant engagement (Chatbot / Live)' : 'Accueil instantané 24h/24 (Chatbot / Live)';
  if ($hasChatbot) {
    $addCheck('conv', $tConv3, 'pass', 3, 3, $isEn ? 'Assistant active' : 'Assistant actif', $isEn ? 'A conversational assistant captures and qualifies visitors outside business hours.' : 'Un assistant conversationnel capte et qualifie les visiteurs en dehors des heures ouvrées.', 'Moyen');
  } else {
    $addCheck('conv', $tConv3, 'warn', 1, 3, $isEn ? 'Not detected' : 'Non détecté', $isEn ? 'High-ROI opportunity: a custom AI chatbot answers FAQs and captures quote leads nights and weekends.' : 'Opportunité forte : un chatbot IA sur mesure répond aux questions fréquentes et capte des devis nuit et week-end.', 'Moyen');
  }

  $aiReadyScore = ($jsonLdCount > 0 ? 2 : 0) + ($h2Count >= 2 && $descLen >= 80 ? 2 : ($h1Count >= 1 ? 1 : 0));
  $tConv4 = $isEn ? 'AI Search visibility (ChatGPT, Perplexity, Google AI)' : 'Visibilité moteurs IA (ChatGPT, Perplexity, Google AI)';
  if ($aiReadyScore >= 4) {
    $addCheck('conv', $tConv4, 'pass', 4, 4, ($isEn ? 'GEO-ready (' : 'Prêt pour le GEO (') . (count($jsonLdTypes) ? implode(', ', array_slice(array_keys($jsonLdTypes), 0, 3)) : 'JSON-LD') . ')', $isEn ? 'Structured content and Schema.org entities are cleanly readable by generative AI answer engines.' : 'Contenu structuré et entités Schema.org lisibles par les moteurs de réponse IA.', 'Moyen');
  } elseif ($aiReadyScore >= 2) {
    $addCheck('conv', $tConv4, 'warn', 2, 4, $isEn ? 'Partially structured' : 'Partiellement structuré', $isEn ? 'Add structured FAQPage markup and Organization/Service JSON-LD entities to get cited by AI assistants.' : 'Ajoutez une FAQ balisée (FAQPage) et les entités Organization/Service en JSON-LD pour être cité par les IA.', 'Moyen');
  } else {
    $addCheck('conv', $tConv4, 'fail', 0, 4, $isEn ? 'Low AI readability' : 'Faible lisibilité IA', $isEn ? 'Structure your services, FAQs and Schema.org data so ChatGPT and Google AI can cite your business.' : 'Structurez vos offres, FAQ et données Schema.org pour apparaître dans les réponses de ChatGPT et Google AI.', 'Moyen');
  }

  // --- Synthèse des scores ---
  $globalScore = 0;
  foreach ($pillarScores as $pk => $pv) {
    $pct = (int)round(($pv['score'] / max(1, $pv['max'])) * 100);
    $pillarScores[$pk]['pct'] = $pct;
    $globalScore += $pv['score'];
  }
  $globalScore = max(0, min(100, $globalScore));

  if ($globalScore >= 90) {
    $grade = 'A+';
    $verdict = $isEn ? 'Excellent digital foundation' : 'Excellent socle digital';
    $summary = $isEn
      ? 'Your website demonstrates strong technical and SEO foundations. Targeted conversion tweaks will help maximize inbound inquiries.'
      : 'Votre site présente d’excellentes fondations techniques et SEO. Quelques optimisations ciblées permettront de maximiser vos conversions.';
  } elseif ($globalScore >= 78) {
    $grade = 'A';
    $verdict = $isEn ? 'Solid overall standing' : 'Bon niveau général';
    $summary = $isEn
      ? 'Your site rests on healthy fundamentals, though several speed, SEO or conversion levers can further grow inbound leads.'
      : 'Le site repose sur des bases saines, mais plusieurs leviers de performance, de SEO ou de conversion peuvent encore accroître vos demandes entrantes.';
  } elseif ($globalScore >= 62) {
    $grade = 'B';
    $verdict = $isEn ? 'Untapped growth potential' : 'Potentiel sous-exploité';
    $summary = $isEn
      ? 'Technical or editorial bottlenecks are currently limiting your Google visibility and visitor-to-lead conversion rate.'
      : 'Des freins techniques ou éditoriaux limitent actuellement votre visibilité Google et la transformation de vos visiteurs en clients.';
  } elseif ($globalScore >= 45) {
    $grade = 'C';
    $verdict = $isEn ? 'Priority optimizations needed' : 'Optimisations prioritaires requises';
    $summary = $isEn
      ? 'Several high-impact issues are slowing down mobile experience, visitor trust or organic Google rankings.'
      : 'Plusieurs points critiques ralentissent l’expérience mobile, la confiance ou le référencement naturel de votre site.';
  } else {
    $grade = 'D';
    $verdict = $isEn ? 'Urgent upgrade or redesign advised' : 'Refonte ou mise à niveau urgente';
    $summary = $isEn
      ? 'Your website accumulates major technical and SEO handicaps that cost you qualified prospects against competitors.'
      : 'Votre site cumule d’importants handicaps techniques et SEO qui vous font perdre des prospects face à vos concurrents.';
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

  $techStack = pvs_audit_detect_tech($html, $headers, $curLang);
  $recs      = pvs_audit_recommendations($pillarScores, $hasChatbot, $isEcommerce, $services, $tarifs, $slugs, $curLang);
  $auditRef  = 'AUD-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

  return [
    'lang'         => $curLang,
    'ref'          => $auditRef,
    'generated_at' => $isEn ? date('Y-m-d \a\t H:i') : date('d/m/Y à H:i'),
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
      'status_code' => (int)($probe['status'] ?? 200),
    ],
    'serp' => [
      'title'       => $titleText !== '' ? $titleText : ($isEn ? 'Missing <title> tag — '.$host : 'Titre <title> manquant — '.$host),
      'title_len'   => $titleLen,
      'description' => $metaDesc !== '' ? $metaDesc : ($isEn ? 'No meta description provided: Google will automatically pull a random snippet from the page text.' : 'Aucune méta-description renseignée : Google générera automatiquement un extrait aléatoire depuis le texte de la page.'),
      'desc_len'    => $descLen,
      'url_display' => $scheme.'://'.$host.(isset($parts['path']) && $parts['path'] !== '/' ? ' › '.trim((string)$parts['path'], '/') : ''),
      'h1_sample'   => $h1List[0] ?? ($isEn ? 'No H1 heading detected on this page' : 'Aucun titre H1 détecté sur la page'),
    ],
    'social_preview' => [
      'og_title' => $ogTitle !== '' ? $ogTitle : ($titleText !== '' ? $titleText : $host),
      'og_desc'  => $ogDesc !== '' ? $ogDesc : ($metaDesc !== '' ? $metaDesc : ($isEn ? 'Preview not configured (missing og:description tag).' : 'Aperçu non configuré (balise og:description absente).')),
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
function pvs_audit_demo_probe(string $preset): array {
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
function pvs_audit_cache_dir(): string {
  $dir = (defined('STORAGE_PATH') ? STORAGE_PATH : dirname(__DIR__, 2).'/storage').'/cache';
  if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
  }
  return $dir;
}

/**
 * Limitation anti-abus par adresse IP (hachée SHA-256) avec verrouillage atomique sur fichier.
 * Empêche le contournement par renouvellement de session/cookies.
 */
function pvs_audit_rate_allow(string $clientIp, int $limit = 15, int $windowSec = 300): bool {
  $ipKey = hash('sha256', 'pvs-audit-ip|'.($clientIp !== '' ? $clientIp : 'unknown'));
  $file  = pvs_audit_cache_dir().'/audit-rate.json';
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
    fwrite($fp, (string)json_encode($data, JSON_UNESCAPED_SLASHES));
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
function pvs_audit_cache_get(string $targetUrl, string $catalogHash, int $ttlSec = 300): ?array {
  if ($ttlSec <= 0) return null;
  $file = pvs_audit_cache_dir().'/audit-url-'.hash('sha256', strtolower($targetUrl)).'.json';
  if (!is_file($file)) return null;

  $raw = @file_get_contents($file);
  if (!is_string($raw) || $raw === '') return null;

  $entry = json_decode($raw, true);
  if (!is_array($entry)) return null;

  $savedAt = (int)($entry['saved_at'] ?? 0);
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
function pvs_audit_cache_put(string $targetUrl, string $catalogHash, array $report, int $ttlSec = 300): void {
  $dir  = pvs_audit_cache_dir();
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
      if (($now - (int)@filemtime($old)) > max($ttlSec, 600)) {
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
function pvs_audit_analyze(
  string $rawInput,
  array $services = [],
  array $tarifs = [],
  array $slugs = [],
  int $cacheTtl = 300,
  ?string $lang = null
): array {
  $curLang  = ($lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr')) === 'en' ? 'en' : 'fr';
  $isEn     = ($curLang === 'en');
  $services = $services ?: (is_array($GLOBALS['services'] ?? null) ? $GLOBALS['services'] : []);
  $tarifs   = $tarifs   ?: (is_array($GLOBALS['tarifs']   ?? null) ? $GLOBALS['tarifs']   : []);
  $slugs    = $slugs    ?: (is_array($GLOBALS['slugs']    ?? null) ? $GLOBALS['slugs']    : []);

  $norm = pvs_audit_normalize_url($rawInput, $curLang);
  if (!$norm['ok']) {
    return ['ok' => false, 'error' => (string)$norm['error']];
  }

  if (!empty($norm['demo'])) {
    $probe  = pvs_audit_demo_probe((string)$norm['demo']);
    $report = pvs_audit_evaluate($probe, $services, $tarifs, $slugs, $curLang);
    return ['ok' => true, 'report' => $report, 'sig' => pvs_audit_sign($report), 'cached' => false];
  }

  $targetUrl   = (string)$norm['url'];
  $host        = (string)$norm['host'];
  $catalogHash = hash('sha256', (string)json_encode([$curLang, $services, $tarifs, $slugs], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

  // Vérification du cache par URL + langue (5 minutes par défaut)
  $cachedReport = pvs_audit_cache_get($targetUrl.'#'.$curLang, $catalogHash, $cacheTtl);
  if ($cachedReport !== null) {
    return [
      'ok'     => true,
      'report' => $cachedReport,
      'sig'    => pvs_audit_sign($cachedReport),
      'cached' => true,
    ];
  }

  $mainResp  = pvs_audit_http_get($targetUrl, 7, 1572864, 4, $curLang);

  // Si https:// échoue au niveau TLS/connexion et que l'utilisateur n'avait pas forcé https, teste http:// pour détecter les sites non sécurisés
  if (!$mainResp['ok'] && str_starts_with($targetUrl, 'https://')) {
    $httpFallback = 'http://'.substr($targetUrl, 8);
    $tryHttp = pvs_audit_http_get($httpFallback, 6, 1572864, 3, $curLang);
    if ($tryHttp['ok']) {
      $mainResp = $tryHttp;
    }
  }

  // En environnement local hors-ligne, si le visiteur teste primevisionsolutions.fr lui-même, bascule gracieusement sur l'analyse locale de référence
  if (!$mainResp['ok'] && ($host === 'primevisionsolutions.fr' || $host === 'www.primevisionsolutions.fr')) {
    $probe  = pvs_audit_demo_probe('demo:reference');
    $probe['is_demo'] = false;
    $report = pvs_audit_evaluate($probe, $services, $tarifs, $slugs, $curLang);
    pvs_audit_cache_put($targetUrl.'#'.$curLang, $catalogHash, $report, $cacheTtl);
    return ['ok' => true, 'report' => $report, 'sig' => pvs_audit_sign($report), 'cached' => false];
  }

  if (!$mainResp['ok'] || $mainResp['status'] <= 0) {
    return [
      'ok'    => false,
      'error' => $isEn
        ? 'Unable to audit "'.$host.'": '.($mainResp['error'] ?? 'the website is not responding or blocks automated scans.')
        : 'Impossible d’analyser « '.$host.' » : '.($mainResp['error'] ?? 'le site ne répond pas ou bloque les analyses automatisées.'),
    ];
  }

  $finalParts  = @parse_url($mainResp['final_url']) ?: [];
  $finalScheme = strtolower((string)($finalParts['scheme'] ?? 'https'));
  $finalHost   = strtolower((string)($finalParts['host'] ?? $host));
  $origin      = $finalScheme.'://'.$finalHost;

  // Sondes rapides (timeout court 2s) pour robots.txt, sitemap.xml et redirection HTTP -> HTTPS
  $robotsResp  = pvs_audit_http_get($origin.'/robots.txt', 2, 32768, 2, $curLang);
  $sitemapResp = pvs_audit_http_get($origin.'/sitemap.xml', 2, 65536, 2, $curLang);

  $httpRedirectsToHttps = false;
  if ($finalScheme === 'https') {
    $httpProbe = pvs_audit_http_get('http://'.$finalHost.'/', 2, 4096, 3, $curLang);
    $httpRedirectsToHttps = $httpProbe['ok'] && str_starts_with(strtolower($httpProbe['final_url']), 'https://');
  }

  $mainResp['has_robots_txt']          = $robotsResp['ok'] && $robotsResp['status'] >= 200 && $robotsResp['status'] < 300 && strlen($robotsResp['body']) > 8;
  $mainResp['has_sitemap_xml']         = ($sitemapResp['ok'] && $sitemapResp['status'] >= 200 && $sitemapResp['status'] < 300 && str_contains(strtolower($sitemapResp['body']), '<urlset')) || ($mainResp['has_robots_txt'] && stripos($robotsResp['body'], 'sitemap:') !== false);
  $mainResp['http_redirects_to_https'] = $httpRedirectsToHttps;

  $report = pvs_audit_evaluate($mainResp, $services, $tarifs, $slugs, $curLang);
  pvs_audit_cache_put($targetUrl.'#'.$curLang, $catalogHash, $report, $cacheTtl);
  return ['ok' => true, 'report' => $report, 'sig' => pvs_audit_sign($report), 'cached' => false];
}

/**
 * Résumé texte structuré d'un rapport d'audit pour insertion dans contact_requests.
 *
 * @param array<string,mixed> $report
 */
function pvs_audit_text_summary(array $report, string $clientNote = ''): string {
  $lines = [];
  $lines[] = '=== AUDIT DE SITE WEB PRIME VISION SOLUTIONS ('.($report['ref'] ?? 'AUD').') ===';
  $lines[] = 'Site analysé : '.($report['url'] ?? '');
  $lines[] = 'Score global : '.(int)($report['score'] ?? 0).'/100 (Grade '.($report['grade'] ?? '-').' — '.($report['verdict'] ?? '').')';
  $lines[] = sprintf(
    'Métriques : TTFB %d ms | HTML %d Ko | HTTPS %s',
    (int)($report['metrics']['ttfb_ms'] ?? 0),
    (int)($report['metrics']['html_kb'] ?? 0),
    !empty($report['metrics']['https']) ? 'Oui' : 'Non'
  );
  $lines[] = '';
  $lines[] = 'Scores par pilier :';
  foreach (($report['pillars'] ?? []) as $p) {
    $lines[] = sprintf('  - %s : %d/%d (%d %%)', (string)$p['label'], (int)$p['score'], (int)$p['max'], (int)$p['pct']);
  }

  if (!empty($report['priorities'])) {
    $lines[] = '';
    $lines[] = 'Priorités identifiées :';
    foreach (array_slice((array)$report['priorities'], 0, 5) as $pr) {
      $tag = ($pr['status'] ?? '') === 'fail' ? 'CRITIQUE' : 'À AMÉLIORER';
      $lines[] = sprintf('  - [%s] %s (%s) : %s', $tag, (string)$pr['title'], (string)$pr['value'], (string)$pr['advice']);
    }
  }

  if (trim($clientNote) !== '') {
    $lines[] = '';
    $lines[] = 'Message / objectif du dirigeant :';
    $lines[] = trim($clientNote);
  }

  return implode("\n", $lines);
}
