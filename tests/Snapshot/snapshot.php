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
function snap_fetch(string $base, array $case, ?string $jar = null): array
{
    // Parcours avec session : la page « prime » est chargée d'abord (même cookie de session), le jeton CSRF
    // de l'élément portant data-endpoint="<endpoint>" est extrait puis injecté à la place de __CSRF__.
    if (isset($case['prime']) && $jar === null) {
        $jar = tempnam(sys_get_temp_dir(), 'jar');
        $page = snap_fetch($base, ['path' => $case['prime']['path']], $jar)['body'];
        $token = '';
        $kind = (string) ($case['prime']['endpoint'] ?? '');
        if ($kind === 'json' && preg_match('#"csrf"\s*:\s*"([a-f0-9]+)"#', $page, $m)) {
            $token = $m[1];
        } elseif (str_starts_with($kind, 'field:') && preg_match('#name="'.preg_quote(substr($kind, 6), '#').'"\s+value="([^"]*)"#', $page, $m)) {
            $token = $m[1];
        } elseif (preg_match('#<[^>]*data-endpoint="'.preg_quote($case['prime']['endpoint'], '#').'"[^>]*>#', $page, $tag)
            && preg_match('#data-csrf="([a-f0-9]+)"#', $tag[0], $m)) {
            $token = $m[1];
        }
        $captcha = preg_match('#(?:combien font|how much is|quanto fa)\D{0,40}?(\d+) \+ (\d+)#iu', $page, $c) ? (string) ((int) $c[1] + (int) $c[2]) : '';
        $fill = static fn ($v) => is_string($v) ? str_replace(['__CSRF__', '__CAPTCHA__'], [$token, $captcha], $v) : $v;
        if (isset($case['post'])) $case['post'] = is_array($case['post']) ? array_map($fill, $case['post']) : $fill($case['post']);
        unset($case['prime']);
        $r = snap_fetch($base, $case, $jar);
        @unlink($jar);
        return $r;
    }
    $ch = curl_init(rtrim($base, '/').$case['path']);
    if ($jar !== null) curl_setopt_array($ch, [CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar]);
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
    if (isset($case['files'])) {
        // Envoi multipart (formulaire avec fichier, ex. CV)
        $fields = is_array($case['post'] ?? null) ? $case['post'] : [];
        foreach ($case['files'] as $field => $file) $fields[$field] = new CURLFile(__DIR__.'/fixtures/'.$file);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    } elseif (isset($case['post'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($case['post']) ? http_build_query($case['post']) : (string)$case['post']);
    }
    $body = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!empty($case['binary'])) $body = '[binaire '.(str_starts_with($body, '%PDF-') ? 'PDF' : 'inconnu').', '.(strlen($body) > 1000 ? '> 1 Ko' : strlen($body).' o').']';
    // Suite du parcours avec la même session (ex. page de confirmation après redirection)
    if (isset($case['then']) && $jar !== null) {
        $next = snap_fetch($base, ['path' => $case['then']], $jar);
        $body .= "\n=== SUITE ".$case['then']." : STATUS ".$next['status']." ===\n".$next['body'];
    }
    return ['status' => $status, 'headers' => $headers, 'body' => $body];
}

/** Ouvre une session d'administration (compte de test créé par run.sh) et retourne le fichier de cookies. */
function snap_admin_login(string $base): string
{
    $jar = tempnam(sys_get_temp_dir(), 'adm');
    $page = snap_fetch($base, ['path' => '/admin/login.php'], $jar)['body'];
    preg_match('#name="csrf" value="([a-f0-9]+)"#', $page, $m);
    snap_fetch($base, ['path' => '/admin/login.php', 'method' => 'POST', 'post' => [
        'csrf' => $m[1] ?? '', 'email' => 'admin@example.test', 'pw' => 'Test-Admin-2026!',
    ]], $jar);
    return $jar;
}

/** Cas exécutés dans l'ordre avec une session d'administration (mode MySQL uniquement). */
function snap_admin_cases(): array
{
    $cases = [];
    foreach (['index', 'articles', 'careers', 'catalog', 'clients', 'contact-requests', 'equipe', 'languages', 'maillage',
              'newsletter', 'pages', 'realisations', 'security', 'settings', 'texts', 'users'] as $i => $p) {
        $cases[sprintf('ADMIN %02d GET %s', $i, $p)] = ['path' => '/admin/'.$p.'.php'];
    }
    // Écriture puis relecture : vérifie l'enregistrement CMS et l'invalidation du cache mémoire.
    $cases['ADMIN 50 POST clients titre'] = ['path' => '/admin/clients.php', 'method' => 'POST', 'csrf_from' => '/admin/clients.php',
        'post' => ['op' => 'title', 'title' => 'Nos clients (test)']];
    $cases['ADMIN 51 GET clients apres ecriture'] = ['path' => '/admin/clients.php'];
    $cases['ADMIN 52 GET articles edition'] = ['path' => '/admin/articles.php?a=prix-site-internet-tpe-pme'];
    $cases['ADMIN 53 GET pages edition'] = ['path' => '/admin/pages.php?a=agence-web-paris'];
    $cases['ADMIN 54 GET contact-requests export'] = ['path' => '/admin/contact-requests.php?export=1'];
    // Après le passage par /admin/texts.php, les textes sont lus en base : les pages publiques doivent rester identiques.
    foreach (['/', '/services', '/creation-site-web', '/tarifs', '/services?lang=en', '/blog/prix-site-internet-tpe-pme', '/carrieres', '/sitemap.xml'] as $i => $p) {
        $cases[sprintf('ADMIN 6%d PUBLIC apres admin %s', $i, $p)] = ['path' => $p, 'public' => true];
    }
    return $cases;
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
        '/(EST|AUD|CAND|PVS|STY|IA|MOB)-\d{8}-[A-Z0-9]{4,8}\b/'   => '$1-YYYYMMDD-REF',
        '/\(D:\d{14}[^)]*\)/'                                   => '(D:DATE)',
        // Date et heure d'affichage des listes de l'administration.
        '/\b\d{2}\/\d{2}\/\d{4}\b/'                            => 'JJ/MM/AAAA',
        '/<small>\d{2}:\d{2}<\/small>/'                         => '<small>HH:MM</small>',
        '/JJ\/MM\/AAAA( à)? \d{1,2}[:h]\d{2}/u'                  => 'JJ/MM/AAAA$1 HH:MM',
        // Double authentification : clé secrète et QR code générés aléatoirement à chaque affichage.
        '/secret=[A-Z2-7]{16,}/'                              => 'secret=TOTP',
        '/(?:[A-Z2-7]{4} ){3,}[A-Z2-7]{4}/'                   => 'TOTP',
        '/<svg[^>]*aria-label="QR code[^>]*>.*?<\/svg>/s'      => '<svg>QR</svg>',
        '/("next_csrf"\s*:\s*")[a-f0-9]+"/'                   => '$1TOKEN"',
        // Dates relatives au jour d'exécution (offres d'emploi) : neutralisées pour que la référence reste valable.
        '/("(?:datePosted|validThrough)"\s*:\s*")[^"]*"/'      => '$1DATE"',
        '/\b\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2})?\b/'     => 'DATETIME',
        '/\b\d{2}\/\d{2}\/\d{4}(?: à| -)? \d{2}[:h]\d{2}(?::\d{2})?\b/u' => 'DATETIME',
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
    // Aperçus (paramètre preview) : jeton invalide => 404 ; contenu publié => en-têtes noindex / no-store.
    foreach (['/blog/inexistant?preview=0123abcd', '/blog/prix-site-internet-tpe-pme?preview=1', '/page-inexistante?preview=0123abcd',
              '/equipe/inconnu?preview=0123abcd', '/carrieres/inexistante?preview=1', '/realisations/inexistante?preview=1'] as $p) $add($p);
    // Filtres de la liste des offres (côté serveur).
    foreach (['/carrieres?skill=php', '/carrieres?q=data', '/carrieres?dept=Ing%C3%A9nierie%20%26%20Tech', '/carrieres?dept=all&skill=angular&q=paris', '/carrieres?q=introuvable'] as $p) $add($p);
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

    // Parcours complets des formulaires de lead (jeton CSRF réel, champ piège, validations, envoi).
    $json = ['Content-Type' => 'application/json'];
    $flows = [
        'chatbot-lead' => ['/chatbot-ask?a=csrf', 'json', [
            'csrf-faux'      => ['csrf' => 'faux', 'name' => 'A'],
            'piege'          => ['csrf' => '__CSRF__', 'website' => 'http://spam'],
            'nom-vide'       => ['csrf' => '__CSRF__', 'name' => '', 'phone' => '0102030405', 'email' => 'a@b.fr', 'consent' => true],
            'tel-vide'       => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'phone' => '', 'email' => 'a@b.fr', 'consent' => true],
            'email-invalide' => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'phone' => '0102030405', 'email' => 'pas-un-email', 'consent' => true],
            'sans-accord'    => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'phone' => '0102030405', 'email' => 'a@b.fr'],
            'valide'         => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'phone' => '0102030405', 'email' => 'jean@example.com', 'service' => 'web', 'context' => 'Question test', 'consent' => true],
        ]],
        'simulateur-lead' => ['/simulateur', '/simulateur-lead', [
            'piege'          => ['csrf' => '__CSRF__', 'website' => 'x'],
            'nom-vide'       => ['csrf' => '__CSRF__', 'name' => '', 'email' => 'a@b.fr', 'consent' => true],
            'email-invalide' => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'email' => 'x', 'consent' => true],
            'tel-invalide'   => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'email' => 'a@b.fr', 'phone' => 'abc', 'consent' => true],
            'sans-accord'    => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'email' => 'a@b.fr'],
            'valide'         => ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'email' => 'jean@example.com', 'phone' => '01 02 03 04 05', 'company' => 'ACME', 'note' => 'Note', 'consent' => true, 'ref' => 'EST-20260101-ABCD', 'config' => ['service' => 'web', 'offer' => 1]],
        ]],
        'atelier-lead' => ['/configurateur-style', '/atelier-lead', [
            'piege'          => ['csrf' => '__CSRF__', 'website' => 'x'],
            'source-inconnue'=> ['csrf' => '__CSRF__', 'source' => 'autre', 'name' => 'Jean Test', 'email' => 'a@b.fr', 'consent' => true],
            'nom-vide'       => ['csrf' => '__CSRF__', 'source' => 'style_config', 'name' => '', 'email' => 'a@b.fr', 'consent' => true],
            'email-invalide' => ['csrf' => '__CSRF__', 'source' => 'style_config', 'name' => 'Jean Test', 'email' => 'x', 'consent' => true],
            'sans-accord'    => ['csrf' => '__CSRF__', 'source' => 'style_config', 'name' => 'Jean Test', 'email' => 'a@b.fr'],
            'valide-style'   => ['csrf' => '__CSRF__', 'source' => 'style_config', 'name' => 'Jean Test', 'email' => 'jean@example.com', 'consent' => true, 'config' => ['ambiance' => 'minimal', 'palette' => 'ocean']],
        ]],
        'audit-lead' => ['/audit-gratuit', '/audit-run', [
            'piege'           => ['csrf' => '__CSRF__', 'website' => 'x'],
            'rapport-invalide'=> ['csrf' => '__CSRF__', 'name' => 'Jean Test', 'email' => 'a@b.fr', 'consent' => true, 'report' => ['url' => 'https://example.com'], 'sig' => 'faux'],
        ]],
    ];
    foreach ($flows as $endpoint => [$primePath, $primeEndpoint, $variants]) {
        foreach ($variants as $label => $payload) {
            $add('/'.$endpoint, ['method' => 'POST', 'name' => 'parcours-'.$label, 'headers' => $json,
                'prime' => ['path' => $primePath, 'endpoint' => $primeEndpoint],
                'post' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
    }
    $add('/chatbot-lead?lang=en', ['method' => 'POST', 'name' => 'parcours-email-invalide-en', 'headers' => $json,
        'prime' => ['path' => '/chatbot-ask?a=csrf&lang=en', 'endpoint' => 'json'],
        'post' => json_encode(['csrf' => '__CSRF__', 'name' => 'John', 'phone' => '0102030405', 'email' => 'bad', 'consent' => true])]);
    // Newsletter, questions au chatbot, audit, PDF, contact et candidatures.
    $nl = ['path' => '/newsletter?a=csrf', 'endpoint' => 'json'];
    $add('/newsletter?a=csrf');
    foreach (['confirm', 'unsub'] as $a) {
        $add('/newsletter?a='.$a.'&t=invalide');
        $add('/newsletter?a='.$a.'&t='.str_repeat('ab', 24));
    }
    foreach ([
        'csrf-faux'      => ['t' => 'faux', 'email' => 'a@b.fr', 'consent' => '1'],
        'piege'          => ['t' => '__CSRF__', 'website' => 'x', 'email' => 'a@b.fr', 'consent' => '1'],
        'email-invalide' => ['t' => '__CSRF__', 'email' => 'invalide', 'consent' => '1'],
        'sans-accord'    => ['t' => '__CSRF__', 'email' => 'jean@example.com'],
        'valide'         => ['t' => '__CSRF__', 'email' => 'jean@example.com', 'consent' => '1', 'src' => 'page'],
    ] as $label => $post) {
        $add('/newsletter', ['method' => 'POST', 'name' => 'json-'.$label, 'headers' => ['Accept' => 'application/json'], 'prime' => $nl, 'post' => $post]);
    }
    $add('/newsletter', ['method' => 'POST', 'name' => 'formulaire-valide', 'prime' => $nl, 'then' => '/newsletter',
        'post' => ['t' => '__CSRF__', 'email' => 'marie@example.com', 'consent' => '1', 'src' => 'footer']]);
    $add('/newsletter', ['method' => 'POST', 'name' => 'formulaire-email-invalide', 'prime' => $nl, 'then' => '/newsletter',
        'post' => ['t' => '__CSRF__', 'email' => 'x', 'consent' => '1']]);

    $ask = ['path' => '/chatbot-ask?a=csrf', 'endpoint' => 'json'];
    foreach (['tarifs' => ['question' => 'Quels sont vos tarifs pour un site vitrine ?'], 'mobile-en' => ['question' => 'Do you build mobile apps?', 'lang' => 'en'],
              'carrieres' => ['question' => 'Recrutez-vous des développeurs PHP ?'], 'vide' => ['question' => ''], 'inconnu' => ['question' => 'zzz qwerty'],
              'service' => ['question' => 'Combien de temps pour une boutique ?', 'service' => 'shop']] as $label => $payload) {
        $add('/chatbot-ask', ['method' => 'POST', 'name' => 'parcours-'.$label, 'headers' => $json, 'prime' => $ask,
            'post' => json_encode(['csrf' => '__CSRF__'] + $payload, JSON_UNESCAPED_UNICODE)]);
    }

    $aud = ['path' => '/audit-gratuit', 'endpoint' => '/audit-run'];
    foreach (['url-invalide' => 'pas une url', 'ip-privee' => 'http://127.0.0.1/', 'localhost' => 'http://localhost/admin', 'vide' => ''] as $label => $url) {
        $add('/audit-run', ['method' => 'POST', 'name' => 'parcours-'.$label, 'headers' => $json, 'prime' => $aud,
            'post' => json_encode(['csrf' => '__CSRF__', 'url' => $url])]);
    }
    $add('/audit-pdf', ['method' => 'POST', 'name' => 'parcours-signature-invalide', 'headers' => $json, 'prime' => $aud,
        'post' => json_encode(['csrf' => '__CSRF__', 'report' => ['host' => 'example.com', 'score' => 50], 'sig' => 'faux'])]);
    $sim = ['path' => '/simulateur', 'endpoint' => '/simulateur-lead'];
    $add('/simulateur-pdf', ['method' => 'POST', 'name' => 'parcours-pdf', 'headers' => $json, 'prime' => $sim, 'binary' => true,
        'post' => json_encode(['csrf' => '__CSRF__', 'ref' => 'EST-20260101-ABCD', 'name' => 'Jean Test', 'config' => ['service' => 'web', 'offer' => 1]])]);
    $add('/simulateur-pdf', ['method' => 'POST', 'name' => 'parcours-csrf-faux', 'headers' => $json, 'prime' => $sim,
        'post' => json_encode(['csrf' => 'faux'])]);

    $ct = ['path' => '/contact', 'endpoint' => 'field:t'];
    $contact = ['t' => '__CSRF__', 'captcha' => '__CAPTCHA__', 'nom' => 'Jean Test', 'email' => 'jean@example.com', 'tel' => '0102030405',
        'entreprise' => 'ACME', 'service' => 'web', 'message' => 'Bonjour, je souhaite un site vitrine pour mon cabinet.', 'consent' => '1',
        'type' => 'new', 'budget' => 'm', 'delai' => 'court'];
    foreach (['valide' => [], 'sans-accord' => ['consent' => ''], 'captcha-faux' => ['captcha' => '999'], 'jeton-faux' => ['t' => 'faux'],
              'piege' => ['website' => 'x'], 'message-court' => ['message' => 'Bonjour']] as $label => $over) {
        $add('/contact', ['method' => 'POST', 'name' => 'parcours-'.$label, 'prime' => $ct, 'then' => '/contact?envoye=1', 'post' => $over + $contact]);
    }

    $car = ['path' => '/carrieres/chef-de-projet-digital', 'endpoint' => 'field:csrf'];
    $apply = ['csrf' => '__CSRF__', 'captcha' => '__CAPTCHA__', 'offer_slug' => 'chef-de-projet-digital', 'civility' => 'Mme',
        'last_name' => 'Test', 'first_name' => 'Marie', 'phone' => '0102030405', 'email' => 'marie@example.com', 'message' => 'Motivée.', 'consent' => '1'];
    foreach (['valide' => [[], ['cv' => 'cv.pdf']], 'sans-cv' => [[], []], 'cv-invalide' => [[], ['cv' => 'cv.txt']],
              'sans-accord' => [['consent' => ''], ['cv' => 'cv.pdf']], 'captcha-faux' => [['captcha' => '999'], ['cv' => 'cv.pdf']]] as $label => [$over, $files]) {
        $c = ['method' => 'POST', 'name' => 'parcours-'.$label, 'prime' => $car, 'post' => $over + $apply];
        if ($files) $c['files'] = $files;
        $add('/carrieres/chef-de-projet-digital', $c);
    }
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
    $fail += snap_check($mode, $file, $name, $actual);
    // Les demandes sont triées par date de création (à la seconde) dans l'administration : on espace les envois aboutis.
    if (str_contains($name, 'valide') && !str_contains($name, 'invalide')) usleep(1100000);
}
if (getenv('SNAP_DB') === 'mysql') {
    $jar = snap_admin_login($base);
    foreach (snap_admin_cases() as $name => $case) {
        $useJar = empty($case['public']) ? $jar : null;
        if (isset($case['csrf_from'])) {
            $form = snap_fetch($base, ['path' => $case['csrf_from']], $jar)['body'];
            preg_match('#name="csrf" value="([a-f0-9]+)"#', $form, $m);
            $case['post']['csrf'] = $m[1] ?? '';
        }
        $fail += snap_check($mode, snap_file($dir, $name), $name, snap_render(snap_fetch($base, $case, $useJar)));
    }
}
if ($mode === 'record') { echo "snapshots enregistrés dans {$dir}\n"; exit(0); }
echo $fail === 0 ? "OK : toutes les routes sont identiques\n" : "{$fail} écart(s)\n";
exit($fail === 0 ? 0 : 1);

function snap_check(string $mode, string $file, string $name, string $actual): int
{
    if ($mode === 'record') { file_put_contents($file, $actual); return 0; }
    $expected = is_file($file) ? (string)file_get_contents($file) : null;
    if ($expected === $actual) return 0;
    {
        $fail = 1;
        echo "ÉCART  {$name}\n";
        if (getenv('SNAP_DIFF')) {
            $tmp = tempnam(sys_get_temp_dir(), 'snap');
            file_put_contents($tmp, $actual);
            passthru('diff -u '.escapeshellarg($file).' '.escapeshellarg($tmp).' | head -40');
            unlink($tmp);
        }
        return $fail;
    }
}
