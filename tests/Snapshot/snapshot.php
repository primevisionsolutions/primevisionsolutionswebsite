<?php
declare(strict_types=1);

/**
 * Filet de non-régression de la version 2 : « photographie » le rendu HTTP de toutes les routes.
 *
 *   php tests/Snapshot/snapshot.php discover <baseUrl>          → (re)génère tests/Snapshot/cases.json
 *   php tests/Snapshot/snapshot.php record   <baseUrl> [dir]    → enregistre les snapshots
 *   php tests/Snapshot/snapshot.php verify   <baseUrl> [dir]    → compare au snapshot de référence (code retour 1 si écart)
 *
 * Chaque snapshot contient : code HTTP, en-têtes significatifs et corps normalisé
 * (jetons, nonces, numéros de version d'assets et valeurs aléatoires neutralisés).
 */

const SNAP_DIR_DEFAULT = __DIR__.'/__snapshots__';
const CASES_FILE       = __DIR__.'/cases.json';

/** En-têtes comparés (les autres — Date, ETag, Last-Modified… — varient légitimement). */
const COMPARED_HEADERS = [
    'location', 'content-type', 'cache-control', 'x-robots-tag', 'x-frame-options',
    'x-content-type-options', 'referrer-policy', 'permissions-policy', 'content-disposition', 'allow',
];

/** @return array{status:int, headers:array<string,string>, body:string} */
function snap_fetch(string $base, array $case): array
{
    $ch = curl_init(rtrim($base, '/').$case['path']);
    $headers = [];
    $reqHeaders = [];
    foreach (($case['headers'] ?? []) as $k => $v) $reqHeaders[] = $k.': '.$v;
    if (!empty($case['cookies'])) $reqHeaders[] = 'Cookie: '.$case['cookies'];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_CUSTOMREQUEST  => $case['method'] ?? 'GET',
        CURLOPT_HTTPHEADER     => $reqHeaders,
        CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$headers): int {
            $p = strpos($line, ':');
            if ($p !== false) {
                $k = strtolower(trim(substr($line, 0, $p)));
                $v = trim(substr($line, $p + 1));
                $headers[$k] = isset($headers[$k]) ? $headers[$k].' | '.$v : $v;
            }
            return strlen($line);
        },
    ]);
    if (isset($case['post'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($case['post']) ? http_build_query($case['post']) : (string)$case['post']);
    }
    $body = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['status' => $status, 'headers' => $headers, 'body' => $body];
}

function snap_normalize(string $s): string
{
    $rules = [
        '/nonce="[^"]*"/'                                   => 'nonce="NONCE"',
        "/'nonce-[^']*'/"                                   => "'nonce-NONCE'",
        '/(name="(?:t|csrf|_token|token)"\s+value=")[^"]*"/' => '$1TOKEN"',
        '/(value=")[a-f0-9]{32,64}(")/'                      => '$1HEX$2',
        '/\?v=\d+/'                                          => '?v=V',
        '/([?&]preview=)[a-f0-9]+/'                          => '$1PREVIEW',
        '/(data-sig=")[^"]*"/'                               => '$1SIG"',
        '/PHPSESSID=[A-Za-z0-9,-]+/'                         => 'PHPSESSID=SID',
        '/pvs_auth=[A-Za-z0-9,-]+/'                          => 'pvs_auth=SID',
        '/(data-csrf=")[^"]*"/'                              => '$1TOKEN"',
        '/\b(EST|AUD|CAND|PVS)-\d{8}-[A-Z0-9]{4,8}\b/'            => '$1-YYYYMMDD-REF',
        '/(combien font|how much is|quanto fa) \d+ \+ \d+/i'     => '$1 A + B',
        '/("csrf"\s*:\s*")[a-f0-9]+"/'                       => '$1TOKEN"',
    ];
    foreach ($rules as $re => $rep) $s = (string)preg_replace($re, $rep, $s);
    return str_replace("\r\n", "\n", $s);
}

function snap_render(array $r): string
{
    $out = 'STATUS '.$r['status']."\n";
    foreach (COMPARED_HEADERS as $h) {
        if (isset($r['headers'][$h])) $out .= $h.': '.snap_normalize($r['headers'][$h])."\n";
    }
    if (isset($r['headers']['set-cookie'])) {
        preg_match_all('/(?:^|\| )([A-Za-z0-9_]+)=/', $r['headers']['set-cookie'], $m);
        $out .= 'set-cookie-names: '.implode(',', $m[1])."\n";
    }
    return $out."\n".snap_normalize($r['body']);
}

function snap_file(string $dir, string $name): string
{
    return rtrim($dir, '/').'/'.preg_replace('/[^a-z0-9._-]+/i', '_', $name).'.snap';
}

function snap_discover(string $base): array
{
    $cases = [];
    $add = static function (string $path, array $extra = []) use (&$cases): void {
        $name = ($extra['method'] ?? 'GET').' '.$path.(isset($extra['name']) ? ' '.$extra['name'] : '');
        unset($extra['name']);
        $cases[$name] = ['path' => $path] + $extra;
    };
    $xml = snap_fetch($base, ['path' => '/sitemap.xml'])['body'];
    preg_match_all('#<loc>https?://[^/]+(/[^<]*)</loc>#', $xml, $m);
    $paths = array_unique(array_merge($m[1], ['/']));
    $seen = array_flip($paths);
    // Liens internes découverts sur les pages du sitemap (pages hors sitemap, ancres exclues)
    foreach ($paths as $p) {
        $html = snap_fetch($base, ['path' => $p])['body'];
        preg_match_all('#href="(/[^"\#?]*)(?:\?[^"\#]*)?"#', $html, $mm);
        foreach ($mm[1] as $l) {
            if (preg_match('#\.(?:css|js|png|jpe?g|webp|svg|ico|pdf|xml|webmanifest|woff2?)$#i', $l) || str_starts_with($l, '/admin')) continue;
            if (!isset($seen[$l])) { $seen[$l] = true; $paths[] = $l; }
        }
    }
    sort($paths);
    foreach ($paths as $p) {
        $add($p);
        $add($p.(str_contains($p, '?') ? '&' : '?').'lang=en');
        $add($p.(str_contains($p, '?') ? '&' : '?').'lang=it');
    }
    // Cas particuliers : redirections, erreurs, en-têtes, endpoints POST et administration
    foreach (['/page-inexistante', '/services/', '/index.php', '/carriere', '/services?lang=fr', '/admin', '/blog/inexistant', '/realisations/inexistante', '/carrieres/inexistante', '/equipe/inconnu'] as $p) $add($p);
    $add('/', ['name' => 'accept-language-en', 'headers' => ['Accept-Language' => 'en-US']]);
    $add('/services', ['name' => 'cookie-lang-en', 'cookies' => 'pv_lang=en']);
    foreach (['/chatbot-ask', '/chatbot-lead', '/simulateur-lead', '/audit-lead', '/atelier-lead', '/audit-run', '/audit-pdf', '/simulateur-pdf', '/newsletter'] as $p) {
        $add($p);
        $add($p, ['method' => 'POST', 'post' => [], 'name' => 'vide']);
    }
    $add('/contact', ['method' => 'POST', 'post' => ['nom' => '', 'email' => 'invalide'], 'name' => 'invalide']);
    $add('/chatbot-ask', ['method' => 'POST', 'post' => '{"q":"Quels sont vos tarifs ?","lang":"fr"}', 'headers' => ['Content-Type' => 'application/json'], 'name' => 'question-tarifs']);
    $add('/chatbot-ask', ['method' => 'POST', 'post' => '{"q":"Do you build mobile apps?","lang":"en"}', 'headers' => ['Content-Type' => 'application/json'], 'name' => 'question-mobile-en']);
    foreach (['/admin/login.php', '/admin/index.php', '/admin/setup.php', '/admin/settings.php'] as $p) $add($p);
    ksort($cases);
    return $cases;
}

$mode = $argv[1] ?? '';
$base = $argv[2] ?? '';
$dir  = $argv[3] ?? SNAP_DIR_DEFAULT;
if (!in_array($mode, ['discover', 'record', 'verify'], true) || $base === '') {
    fwrite(STDERR, "Usage : php tests/Snapshot/snapshot.php discover|record|verify <baseUrl> [dir]\n");
    exit(2);
}

if ($mode === 'discover') {
    $cases = snap_discover($base);
    file_put_contents(CASES_FILE, json_encode($cases, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    echo count($cases)." cas enregistrés dans ".CASES_FILE."\n";
    exit(0);
}

$cases = json_decode((string)file_get_contents(CASES_FILE), true);
if (!is_array($cases)) { fwrite(STDERR, "cases.json introuvable : lancez d'abord « discover ».\n"); exit(2); }
if ($mode === 'record' && !is_dir($dir)) mkdir($dir, 0775, true);

$fail = 0;
foreach ($cases as $name => $case) {
    $actual = snap_render(snap_fetch($base, $case));
    $file = snap_file($dir, $name);
    if ($mode === 'record') { file_put_contents($file, $actual); continue; }
    $expected = is_file($file) ? (string)file_get_contents($file) : null;
    if ($expected !== $actual) {
        $fail++;
        echo "ÉCART  {$name}\n";
        if (getenv('SNAP_DIFF')) {
            $tmp = tempnam(sys_get_temp_dir(), 'snap');
            file_put_contents($tmp, $actual);
            passthru('diff -u '.escapeshellarg($file).' '.escapeshellarg($tmp).' | head -40');
            unlink($tmp);
        }
    }
}
if ($mode === 'record') { echo count($cases)." snapshots enregistrés dans {$dir}\n"; exit(0); }
echo $fail === 0 ? "OK : ".count($cases)." routes identiques\n" : "{$fail} écart(s) sur ".count($cases)." routes\n";
exit($fail === 0 ? 0 : 1);
