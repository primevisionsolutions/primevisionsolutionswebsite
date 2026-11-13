<?php
// Tableau de bord : fonctions communes (session, protection CSRF, mise en page, nettoyage du HTML).
require_once dirname(__DIR__, 2).'/src/bootstrap.php';
require_once __DIR__.'/users.php';
require_once __DIR__.'/totp.php';
require_once SRC_PATH.'/Support/qrcode.php';
require_once SRC_PATH.'/Support/images.php';

define('ROOT', PUBLIC_PATH);
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store'); header('X-Frame-Options: DENY');
session_name(PVS_AUTH_SESSION);
session_set_cookie_params([
  'lifetime' => 0,
  'path'     => (PVS_BASE !== '' ? PVS_BASE : '/'),
  'httponly' => true,
  'samesite' => 'Lax',
  'secure'   => pvs_is_https(),
]);
pvs_session_path(); ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1'); session_start();

const ADMIN_IDLE_TIMEOUT = 7200; // 2 heures d'inactivité maximale

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function p(string $k): string { return trim((string)($_POST[$k] ?? '')); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok(): bool {
  // Jeton obligatoire : sans cette vérification, hash_equals('', '') accepterait un POST sans jeton
  // lorsque la session n'en contient pas encore (par exemple juste après la connexion).
  $expected = (string)($_SESSION['csrf'] ?? '');
  $given    = (string)($_POST['csrf'] ?? '');
  return $expected !== '' && $given !== '' && hash_equals($expected, $given);
}
function go(string $u): void { header('Location: '.(strpos($u, '/') === 0 ? PVS_BASE : '').$u); exit; }
function flash(?string $m = null, string $t = 'ok') {
  if ($m !== null) { $_SESSION['fl'] = [$m, $t]; return null; }
  $f = $_SESSION['fl'] ?? null; unset($_SESSION['fl']); return $f;
}
function ok_slug(string $s): bool { return (bool)preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $s) && strlen($s) <= 80; }
function current_admin(): ?array { return $GLOBALS['__adm_user'] ?? null; }
function admin_public_lang(): string {
  if (!function_exists('pvs_active_languages')) return 'fr';
  $active = pvs_active_languages();
  if (count($active) <= 1) return 'fr';
  if (isset($_GET['lang']) && is_scalar($_GET['lang'])) {
    $g = strtolower(trim((string)$_GET['lang']));
    if (isset($active[$g])) return $g;
  }
  $ck = defined('PVS_LANG_COOKIE') ? (string)($_COOKIE[PVS_LANG_COOKIE] ?? '') : '';
  if ($ck !== '' && isset($active[$ck])) return $ck;
  $det = function_exists('pvs_detect_browser_lang') ? pvs_detect_browser_lang() : null;
  if ($det !== null && isset($active[$det])) return $det;
  return isset($active['en']) ? 'en' : 'fr';
}
function need_login(): void {
  if (!cms_db_enabled() || !admin_users_ready()) go('/admin/login.php');
  if (admin_users_count() === 0) go('/admin/setup.php');
  $uid = (int)($_SESSION['uid'] ?? 0);
  if (empty($_SESSION['ok']) || $uid <= 0) go('/admin/login.php');
  $now = time();
  if (isset($_SESSION['last_seen']) && ($now - (int)$_SESSION['last_seen']) > ADMIN_IDLE_TIMEOUT) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Votre session a expiré après 2 heures d’inactivité. Veuillez vous reconnecter.', 'err');
    go('/admin/login.php');
  }
  $user = admin_user_find($uid);
  $curPwh = $user !== null ? admin_pw_fingerprint($user['password_hash']) : '';
  if ($user === null || !$user['is_active'] || (isset($_SESSION['pwh']) && !hash_equals((string)$_SESSION['pwh'], $curPwh))) {
    $_SESSION = [];
    session_regenerate_id(true);
    go('/admin/login.php');
  }
  $_SESSION['pwh']       = $curPwh;
  $_SESSION['last_seen'] = $now;
  if (!isset($_SESSION['regen_at']) || ($now - (int)$_SESSION['regen_at']) > 900) {
    session_regenerate_id(true);
    $_SESSION['regen_at'] = $now;
  }
  $GLOBALS['__adm_user'] = $user;
}
function need_super_admin(): void {
  need_login();
  $me = current_admin();
  if (($me['role'] ?? 'super_admin') !== 'super_admin') {
    flash('Action réservée aux comptes super-administrateurs.', 'err');
    go('/admin/index.php');
  }
}
// Adresses que le site utilise déjà : une page du tableau de bord ne peut pas les prendre.
function reserved(string $s): bool {
  global $slugs;
  return in_array($s, array_merge(['admin','assets','includes','data','blog','equipe','sitemap','realisations','carrieres','carriere','newsletter','robots','page','article','service','index','404','diagnostic'], array_values($slugs)), true)
    || route_reserved($s) || is_file(ROOT.'/'.$s.'.php') || file_exists(ROOT.'/'.$s);
}

// Ne garde que les balises et attributs sûrs (pas de script, iframe, onclick, javascript:…).
function clean_html(string $html): string {
  if (function_exists('pvs_strip_markdown_fences')) $html = pvs_strip_markdown_fences($html);
  $ok = ['p'=>[],'h2'=>[],'h3'=>[],'h4'=>[],'ul'=>[],'ol'=>[],'li'=>[],'strong'=>[],'b'=>[],'em'=>[],'i'=>[],'u'=>[],'s'=>[],'br'=>[],'hr'=>[],'blockquote'=>[],'code'=>[],'pre'=>[],'div'=>[],'span'=>[],
         'table'=>[],'caption'=>[],'thead'=>[],'tbody'=>[],'tr'=>[],'td'=>['colspan','rowspan'],'th'=>['scope','colspan','rowspan'],'a'=>['href','target','rel'],'img'=>['src','alt','width','height']];
  $d = new DOMDocument(); libxml_use_internal_errors(true);
  $d->loadHTML('<?xml encoding="utf-8"?><div id="r">'.$html.'</div>');
  libxml_clear_errors();
  $root = $d->getElementById('r');
  if (!$root) return '';
  clean_node($root, $ok);
  $out = ''; foreach ($root->childNodes as $c) $out .= $d->saveHTML($c);
  $out = trim($out);
  return function_exists('pvs_strip_markdown_fences') ? pvs_strip_markdown_fences($out) : $out;
}
function clean_node(DOMNode $n, array $ok): void {
  $dropTags = ['script','style','iframe','object','embed','form','link','meta','svg','math','template','noscript','textarea','title','xmp','base','applet','frame','frameset','portal'];
  foreach (iterator_to_array($n->childNodes) as $c) {
    if ($c->nodeType === XML_COMMENT_NODE || $c->nodeType === XML_PI_NODE || $c->nodeType === XML_CDATA_SECTION_NODE) {
      $n->removeChild($c);
      continue;
    }
    if ($c->nodeType !== XML_ELEMENT_NODE) continue;
    $t = strtolower($c->nodeName);
    if (in_array($t, $dropTags, true)) { $n->removeChild($c); continue; }
    clean_node($c, $ok);
    if (!isset($ok[$t])) { while ($c->firstChild) $n->insertBefore($c->firstChild, $c); $n->removeChild($c); continue; }
    foreach (iterator_to_array($c->attributes) as $a) {
      $k = strtolower($a->name); $v = trim($a->value);
      $keep = $k === 'class' || in_array($k, $ok[$t], true);
      if ($keep && $k === 'class') {
        $vClean = trim((string)preg_replace('/[^A-Za-z0-9 _-]+/', '', $v));
        if ($vClean === '' || strlen($vClean) > 120) {
          $keep = false;
        } elseif ($vClean !== $v) {
          $c->setAttribute('class', $vClean);
        }
      }
      if ($keep && ($k === 'href' || $k === 'src')) {
        // Autorise uniquement http(s)://, mailto:, tel:, #ancre ou chemin relatif local commençant par un seul '/' (bloque //evil.com et /\evil.com)
        $vCheck = (string)preg_replace('/[\x00-\x20\x7F]+/', '', $v);
        if (!preg_match('#^(?:https?://|mailto:|tel:|/(?![/\\\\])|\#)#i', $vCheck)) {
          $keep = false;
        }
      }
      if ($keep && in_array($k, ['colspan', 'rowspan', 'width', 'height'], true) && !preg_match('/^\d{1,4}$/', $v)) {
        $keep = false;
      }
      if (!$keep) $c->removeAttribute($a->name);
    }
    if ($t === 'a' && $c->getAttribute('target') === '_blank') $c->setAttribute('rel', 'noopener noreferrer');
  }
}

// ---------------------------------------------------------------------------------------------
// Interface : icônes, données de la barre latérale, feuille de style, gabarit.
// ---------------------------------------------------------------------------------------------

// Icônes (tracés SVG 24×24). Usage : echo aico('home');
function aico(string $n): string {
  static $p = [
    'home'   => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
    'inbox'  => '<path d="M3 13l3-8h12l3 8"/><path d="M3 13v6h18v-6h-5l-1 2H9l-1-2z"/>',
    'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    'doc'    => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',
    'image'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 9"/>',
    'layers' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
    'users'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.5a3.5 3.5 0 010 7M18 14.5c2.2.7 3.5 2.6 3.5 5.5"/>',
    'tag'    => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
    'cog'    => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M19.1 4.9L17 7M7 17l-2.1 2.1"/>',
    'ext'    => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/>',
    'out'    => '<path d="M9 4H5a1 1 0 00-1 1v14a1 1 0 001 1h4M16 8l4 4-4 4M20 12H9"/>',
    'plus'   => '<path d="M12 5v14M5 12h14"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    'sun'    => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5"/>',
    'moon'   => '<path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/>',
    'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'check'  => '<path d="M5 12l4 4 10-10"/>',
    'alert'  => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.5"/>',
    'down'   => '<path d="M12 4v12M7 11l5 5 5-5M5 20h14"/>',
    'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>',
    'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'trend'  => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
    'user'   => '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'edit'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>',
    'trash'  => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6"/><path d="M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2"/>',
    'shield'    => '<path d="M12 3l8 3.5V12c0 5-3.4 8.2-8 9.8-4.6-1.6-8-4.8-8-9.8V6.5z"/>',
    'globe'     => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14.5 14.5 0 010 18M12 3a14.5 14.5 0 000 18"/>',
    'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2"/><path d="M3 13h18"/>',
  ];
  return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.($p[$n] ?? '').'</svg>';
}

// Nombre de nouvelles demandes de devis (pastille du menu). 0 si MySQL n'est pas configuré.
function admin_new_requests(): int {
  static $n = null;
  if ($n !== null) return $n;
  $n = 0;
  if (function_exists('cms_db_enabled') && cms_db_enabled()) {
    try { $n = (int)cms_db()->query("SELECT COUNT(*) FROM contact_requests WHERE status = 'new'")->fetchColumn(); } catch (Throwable $e) { $n = 0; }
  }
  return $n;
}

// Nombre de nouvelles candidatures RH non lues (pastille du menu Carrières & RH).
function admin_new_applications(): int {
  static $n = null;
  if ($n !== null) return $n;
  require_once dirname(__DIR__).'/Cms/careers.php';
  $n = careers_new_applications_count();
  return $n;
}

const ADMIN_CSS = <<<'CSS'
:root{--bg:#F5F7FC;--surface:#fff;--surface2:#F8FAFE;--ink:#0B1530;--mut:#5F6B88;--line:#E4E9F4;--ac:#0B5CFF;--ac2:#00B8FF;--on:#fff;--soft:#EAF1FF;
--danger:#B42318;--dsoft:#FDECEA;--ok:#0E7A4B;--osoft:#E4F6EC;--warn:#A15C07;--wsoft:#FEF1DC;--info:#0B5CFF;--isoft:#EAF1FF;
--sh:0 1px 2px rgba(11,21,48,.04),0 10px 28px -16px rgba(11,21,48,.18);--r:16px;--side:268px;color-scheme:light}
:root[data-theme=dark]{--bg:#070D1F;--surface:#0E1731;--surface2:#0B1329;--ink:#EEF2FC;--mut:#9DAACB;--line:#1E2B50;--ac:#5B9BFF;--ac2:#00B8FF;--on:#06122E;--soft:#12224C;
--danger:#FF9A94;--dsoft:#3A1A20;--ok:#5EE1A0;--osoft:#0F2E24;--warn:#F6B25B;--wsoft:#3A2A10;--info:#8DB8FF;--isoft:#12224C;
--sh:0 1px 2px rgba(0,0,0,.3),0 14px 34px -16px rgba(0,0,0,.7);color-scheme:dark}
*{box-sizing:border-box}[hidden]{display:none!important}
html{scroll-behavior:smooth}@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{animation:none!important;transition:none!important}}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.55 "Public Sans",system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
a{color:var(--ac)}
:focus-visible{outline:3px solid color-mix(in srgb,var(--ac) 55%,transparent);outline-offset:2px;border-radius:8px}
h1,h2,h3{font-family:"Bricolage Grotesque","Public Sans",system-ui,sans-serif;letter-spacing:-.02em;line-height:1.15;margin:0}
.i{width:1.15rem;height:1.15rem;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}

/* ---------- Structure ---------- */
.app{min-height:100vh}
.mw{margin-left:var(--side);min-width:0;min-height:100vh;display:flex;flex-direction:column}
.side{position:fixed;inset:0 auto 0 0;width:var(--side);z-index:60;display:flex;flex-direction:column;padding:1.1rem .85rem 1rem;overflow-y:auto;color:#B9C5E4;background:linear-gradient(185deg,#0A1638 0%,#050B1E 70%);border-right:1px solid #16224A;transition:transform .3s cubic-bezier(.2,.7,.2,1)}
.brand{display:flex;align-items:center;gap:.75rem;padding:.35rem .6rem 1.1rem;color:#fff;text-decoration:none}
.brand img{height:34px;width:auto}
.brand b{display:block;font:700 1.02rem/1.15 "Bricolage Grotesque",sans-serif;letter-spacing:-.02em}
.brand small{display:block;color:#7F8EB8;font-size:.78rem;margin-top:.1rem}
.gh{margin:1.15rem .75rem .35rem;font-size:.8rem;font-weight:600;color:#6F7FA8}
.nl{position:relative;display:flex;align-items:center;gap:.75rem;width:100%;padding:.58rem .75rem;border-radius:11px;color:#C4CFEA;text-decoration:none;background:none;border:0;font:inherit;font-weight:500;text-align:left;cursor:pointer;transition:background .2s,color .2s}
.nl:hover{background:rgba(255,255,255,.07);color:#fff}
.nl.on{color:#fff;background:linear-gradient(90deg,rgba(11,92,255,.42),rgba(11,92,255,.12));box-shadow:inset 3px 0 0 #5B9BFF}
.nl .i{color:#7FA8FF}.nl.on .i{color:#fff}
.nl .bd{margin-left:auto;min-width:1.35rem;padding:.05rem .45rem;border-radius:99px;background:#E5484D;color:#fff;font-size:.74rem;font-weight:700;text-align:center}
.side form{margin:0}
.side .foot{margin-top:auto;padding-top:1rem;border-top:1px solid #16224A}
.scrim{position:fixed;inset:0;z-index:55;background:rgba(3,7,20,.6);backdrop-filter:blur(2px)}

.top{position:sticky;top:0;z-index:40;display:flex;align-items:center;gap:.7rem;padding:.7rem 2rem;background:color-mix(in srgb,var(--bg) 84%,transparent);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border-bottom:1px solid var(--line)}
.crumb{display:flex;align-items:center;gap:.5rem;color:var(--mut);font-size:.9rem;min-width:0}
.crumb b{color:var(--ink);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.crumb i{font-style:normal;opacity:.5}
.sp{flex:1}
.ib{display:inline-grid;place-items:center;width:40px;height:40px;border-radius:11px;border:1px solid var(--line);background:var(--surface);color:var(--ink);cursor:pointer;transition:border-color .2s,color .2s}
.ib:hover{border-color:var(--ac);color:var(--ac)}
#menu{display:none}
.kbd-btn{display:inline-flex;align-items:center;gap:.6rem;height:40px;padding:0 .8rem 0 .9rem;border-radius:11px;border:1px solid var(--line);background:var(--surface);color:var(--mut);font:inherit;font-size:.9rem;cursor:pointer;min-width:15rem;transition:border-color .2s}
.kbd-btn:hover{border-color:var(--ac)}
.kbd-btn kbd{margin-left:auto;padding:.05rem .45rem;border-radius:6px;border:1px solid var(--line);background:var(--surface2);font:inherit;font-size:.78rem}
#theme .sun{display:none}:root[data-theme=dark] #theme .sun{display:block}:root[data-theme=dark] #theme .moon{display:none}
.vis{display:inline-flex;align-items:center;gap:.5rem;height:40px;padding:0 .95rem;border-radius:11px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font:inherit;font-weight:600;font-size:.9rem;text-decoration:none;cursor:pointer;transition:border-color .2s,color .2s,background .2s}
.vis:hover{border-color:var(--ac);color:var(--ac)}
.top form{margin:0;display:inline-flex}
.vis.out-top:hover{border-color:var(--danger);color:var(--danger);background:var(--dsoft)}
.usr-chip{display:inline-flex;align-items:center;gap:.55rem;height:40px;padding:0 .75rem 0 .38rem;border-radius:99px;border:1px solid var(--line);background:var(--surface);color:var(--ink);text-decoration:none;font-size:.86rem;font-weight:600;max-width:14rem;transition:border-color .2s,color .2s}
.usr-chip:hover{border-color:var(--ac);color:var(--ac)}
.usr-chip span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.usr-av{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--ac),var(--ac2));color:#fff;font:700 .76rem/1 "Bricolage Grotesque",sans-serif;letter-spacing:.02em;flex:none}
.side-usr{display:flex;align-items:center;gap:.65rem;padding:.55rem .65rem;margin-bottom:.35rem;border-radius:11px;background:rgba(255,255,255,.05);color:#fff;text-decoration:none;min-width:0}
.side-usr:hover{background:rgba(255,255,255,.09);color:#fff}
.side-usr div{min-width:0;flex:1}
.side-usr b{display:block;font-size:.86rem;font-weight:600;color:#fff;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.side-usr small{display:block;font-size:.75rem;color:#8CA0CE;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.u-cell{display:flex;align-items:center;gap:.75rem}
.u-cell .usr-av{width:36px;height:36px;font-size:.84rem}
.u-cell b{display:block;color:var(--ink);font-weight:600}
.u-cell small{display:block;font-size:.82rem;color:var(--mut)}
.pw-wrap{position:relative}
.pw-wrap input{padding-right:4.6rem}
.pw-tog{position:absolute;right:.45rem;top:50%;translate:0 -50%;border:1px solid var(--line);background:var(--surface2);color:var(--mut);border-radius:8px;padding:.22rem .55rem;font:600 .76rem/1.2 inherit;cursor:pointer}
.pw-tog:hover{border-color:var(--ac);color:var(--ac)}

main{width:100%;max-width:1260px;margin:0 auto;padding:1.9rem 2rem 2rem;flex:1}
.ph{margin:0 0 1.5rem}
.ph h1{font-size:clamp(1.55rem,2.6vw,2rem)}
.ph p{margin:.35rem 0 0;color:var(--mut);max-width:60ch}
.pf{padding:1rem 2rem 1.6rem;color:var(--mut);font-size:.85rem;text-align:center}

/* ---------- Cartes, titres ---------- */
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--r);padding:1.4rem;margin-bottom:1.2rem;box-shadow:var(--sh);overflow-x:auto}
.card>h2,.card>.ch{font-size:1.08rem;margin:0 0 .9rem}
.ch{display:flex;align-items:center;justify-content:space-between;gap:1rem}
.ch h2{font-size:1.08rem}.ch a{font-size:.88rem;font-weight:600;text-decoration:none}.ch a:hover{text-decoration:underline}
small,.mut{color:var(--mut);font-weight:400}
.mut{margin:0 0 .9rem}
code{padding:.1rem .4rem;border-radius:6px;background:var(--soft);color:var(--ink);font-size:.88em}

/* ---------- Boutons ---------- */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.58rem 1.1rem;border:1px solid transparent;border-radius:11px;background:linear-gradient(135deg,var(--ac),color-mix(in srgb,var(--ac) 62%,var(--ac2)));color:var(--on);font:inherit;font-weight:600;line-height:1.2;text-decoration:none;cursor:pointer;box-shadow:0 10px 20px -12px var(--ac);transition:transform .2s,filter .2s,border-color .2s,color .2s}
.btn:hover{transform:translateY(-1px);filter:brightness(1.07)}
.btn:active{transform:none}
.btn.alt{background:var(--surface);color:var(--ink);border-color:var(--line);box-shadow:none}
.btn.alt:hover{border-color:var(--ac);color:var(--ac);filter:none}
.btn.red{background:#C0262D;color:#fff;box-shadow:0 10px 20px -12px #C0262D}
.btn.sm{padding:.3rem .75rem;font-size:.85rem;border-radius:9px}
.btn:disabled{opacity:.4;cursor:not-allowed;transform:none;filter:none}
.btn .i{width:1.05rem;height:1.05rem}

/* ---------- Tableaux ---------- */
table{width:100%;border-collapse:separate;border-spacing:0;font-size:.92rem}
th{padding:.7rem .95rem;text-align:left;font-size:.83rem;font-weight:600;color:var(--mut);background:var(--surface2);border-bottom:1px solid var(--line);white-space:nowrap}
tr:first-child th:first-child{border-top-left-radius:10px}tr:first-child th:last-child{border-top-right-radius:10px}
td{padding:.85rem .95rem;text-align:left;vertical-align:middle;border-bottom:1px solid var(--line)}
tr:last-child>td{border-bottom:0}
tr:hover>td{background:var(--surface2)}
td a{font-weight:600;text-decoration:none}td a:hover{text-decoration:underline}
td .btn{text-decoration:none}
td.bar{display:table-cell;margin:0;white-space:nowrap;text-align:right}
td.bar form,td.bar>a{display:inline-block;margin-left:.3rem;vertical-align:middle}
td form{display:inline}
td details summary{cursor:pointer;color:var(--ac);font-weight:600;font-size:.86rem}
td details[open] summary{margin-bottom:.4rem}
td img.lg{display:block}
.tsearch{position:relative;margin:0 0 .8rem;max-width:22rem}
.tsearch .i{position:absolute;left:.8rem;top:50%;translate:0 -50%;color:var(--mut)}
.tsearch input{padding-left:2.4rem}
.empty-row td{padding:2rem;text-align:center;color:var(--mut)}

/* ---------- Étiquettes d'état ---------- */
.tag{display:inline-flex;align-items:center;gap:.4rem;padding:.14rem .7rem;border-radius:99px;font-size:.8rem;font-weight:600;white-space:nowrap;background:color-mix(in srgb,var(--mut) 14%,transparent);color:var(--mut)}
.tag::before{content:"";width:.42rem;height:.42rem;border-radius:50%;background:currentColor}
.t-ok{background:var(--osoft);color:var(--ok)}.t-warn{background:var(--wsoft);color:var(--warn)}.t-info{background:var(--isoft);color:var(--info)}.t-bad{background:var(--dsoft);color:var(--danger)}

/* ---------- Formulaires ---------- */
label{display:block;margin:1.05rem 0 .35rem;font-size:.9rem;font-weight:600}
.card>label:first-child,.card>form>label:first-child,.row>div>label:first-child{margin-top:0}
label:has(>input:not([type=checkbox]):not([type=radio]),>select,>textarea){margin-bottom:0}
label>input:not([type=checkbox]):not([type=radio]),label>select,label>textarea{margin-top:.35rem}
label>.ref-fr+input,label>.ref-fr+select,label>.ref-fr+textarea{margin-top:0}
label small{font-size:.84rem}
label:has(>input[type=checkbox]){display:flex;align-items:center;gap:.6rem;font-weight:500}
input,select,textarea{width:100%;padding:.65rem .85rem;border:1px solid var(--line);border-radius:11px;background:var(--surface);color:var(--ink);font:inherit;transition:border-color .2s,box-shadow .2s,background .2s}
input:hover,select:hover,textarea:hover{border-color:color-mix(in srgb,var(--ac) 45%,var(--line))}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--ac);box-shadow:0 0 0 4px color-mix(in srgb,var(--ac) 18%,transparent)}
input::placeholder,textarea::placeholder{color:color-mix(in srgb,var(--mut) 70%,transparent)}
input[readonly]{background:var(--surface2);color:var(--mut)}
input[type=checkbox]{width:1.1rem;height:1.1rem;padding:0;margin:0;accent-color:var(--ac);flex:none}
input[type=file]{padding:.5rem;background:var(--surface2);border-style:dashed;cursor:pointer}
input[type=file]::file-selector-button{margin-right:.8rem;padding:.35rem .8rem;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font:inherit;font-weight:600;cursor:pointer}
select{appearance:none;padding-right:2.4rem;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%238A96B4' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right .75rem center;background-size:1.1rem}
textarea{resize:vertical;min-height:5.5rem;line-height:1.5}
.row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:.95rem 1.2rem;margin-top:1.05rem;align-items:end}
.row:has(>.offer-box){align-items:stretch}
.row>div{min-width:0}
:is(.card,form,div)>.row:first-child,:is(h2,h3,h4,.mut,label)+.row,form>input[type=hidden]+.row,form>input[type=hidden]+input[type=hidden]+.row,form>input[type=hidden]+input[type=hidden]+input[type=hidden]+.row,form>input[type=hidden]+input[type=hidden]+input[type=hidden]+input[type=hidden]+.row{margin-top:0}
.bar{display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-top:1.2rem}.bar form{margin:0;display:inline}
form.card>.bar,form>.bar:last-child{padding-top:1.2rem;border-top:1px solid var(--line)}
.cc{margin-top:.25rem;font-size:.8rem;color:var(--mut);text-align:right}
.pv{display:flex;flex-wrap:wrap;gap:.5rem;margin:.5rem 0 0}.pv img{max-height:84px;max-width:140px;border-radius:10px;border:1px solid var(--line)}
.lg{max-height:42px;max-width:130px;background:#fff;border:1px solid var(--line);border-radius:8px;padding:4px;vertical-align:middle}
.thumb{max-width:240px;border-radius:12px;border:1px solid var(--line);display:block;margin:.5rem 0}
h2+form,h2+.mut{margin-top:0}

/* ---------- Éditeur ---------- */
.tb{display:flex;gap:.3rem;flex-wrap:wrap;margin:.35rem 0;padding:.4rem;border:1px solid var(--line);border-bottom:0;border-radius:11px 11px 0 0;background:var(--surface2)}
.tb button{padding:.3rem .65rem;border:1px solid transparent;background:none;border-radius:8px;color:var(--ink);cursor:pointer;font:inherit;font-size:.86rem;font-weight:500;transition:background .15s,border-color .15s}
.tb button:hover{background:var(--surface);border-color:var(--line);color:var(--ac)}
#ed{min-height:360px;border:1px solid var(--line);border-radius:0 0 11px 11px;padding:1rem 1.2rem;background:var(--surface);overflow:auto;line-height:1.7}
#ed:focus{outline:none;border-color:var(--ac);box-shadow:0 0 0 4px color-mix(in srgb,var(--ac) 18%,transparent)}
#ed h2{font-size:1.4rem;margin:1rem 0 .4rem}#ed h3{font-size:1.15rem;margin:.9rem 0 .3rem}#ed img{max-width:100%;border-radius:8px}
#ed blockquote{margin:1rem 0;padding:.4rem 1rem;border-left:3px solid var(--ac);color:var(--mut)}
#src{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.85rem;border-radius:0 0 11px 11px}

/* ---------- Messages ---------- */
.fl{display:flex;gap:.6rem;align-items:flex-start;padding:.8rem 1rem;border-radius:12px;margin:0 0 1rem;background:var(--osoft);color:var(--ok);border:1px solid color-mix(in srgb,var(--ok) 30%,transparent);font-weight:500}
.fl.err{background:var(--dsoft);color:var(--danger);border-color:color-mix(in srgb,var(--danger) 30%,transparent)}
.toasts{position:fixed;top:1rem;right:1rem;z-index:120;display:grid;gap:.6rem;width:min(26rem,calc(100vw - 2rem))}
.toast{display:flex;align-items:flex-start;gap:.7rem;padding:.85rem .9rem .85rem 1rem;border-radius:14px;background:var(--surface);color:var(--ink);border:1px solid var(--line);border-left:4px solid var(--ok);box-shadow:var(--sh),0 24px 44px -22px rgba(0,0,0,.4);animation:tin .4s cubic-bezier(.2,.7,.2,1)}
.toast.err{border-left-color:#E5484D}.toast .i{margin-top:.15rem;color:var(--ok)}.toast.err .i{color:#E5484D}
.toast p{margin:0;flex:1;font-weight:500}.toast button{border:0;background:none;color:var(--mut);cursor:pointer;font-size:1.3rem;line-height:1;padding:0 .2rem}
.toast.out{opacity:0;transform:translateX(12px);transition:opacity .4s,transform .4s}
@keyframes tin{from{opacity:0;transform:translateY(-10px)}}

/* ---------- Tableau de bord ---------- */
.hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:1.5rem;flex-wrap:wrap;margin-bottom:1.2rem;padding:1.7rem 1.9rem;border-radius:20px;color:#fff;background:radial-gradient(60% 140% at 100% 0%,rgba(0,184,255,.35),transparent 60%),linear-gradient(135deg,#0B5CFF,#102A74 55%,#050B1E)}
.hero h2{font-size:clamp(1.4rem,2.4vw,1.85rem);color:#fff}
.hero p{margin:.4rem 0 0;color:#CFDBFF;max-width:46ch}
.hero .bar{margin:0}
.hero .btn{background:#fff;color:#0A2A7A;box-shadow:none}.hero .btn.alt{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.3)}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem;margin-bottom:1.2rem}
.stats .card{margin:0;padding:1.1rem 1.2rem;color:var(--mut)}
.stats .card b{display:block;font:700 1.9rem/1.1 "Bricolage Grotesque",sans-serif;letter-spacing:-.03em;color:var(--ink)}
a.kpi{display:grid;grid-template-columns:auto 1fr;column-gap:.9rem;align-items:center;text-decoration:none;color:var(--mut);transition:transform .25s,border-color .25s}
a.kpi:hover{transform:translateY(-3px);border-color:var(--ac)}
.kpi-ic{grid-row:span 2;display:grid;place-items:center;width:2.8rem;height:2.8rem;border-radius:13px;background:var(--soft);color:var(--ac)}
.kpi-ic .i{width:1.3rem;height:1.3rem}
a.kpi small{font-size:.86rem}
.kpi.hot{border-color:color-mix(in srgb,#E5484D 55%,var(--line))}.kpi.hot .kpi-ic{background:var(--dsoft);color:#E5484D}
.g2{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:1.2rem;align-items:start}
.g2>div>.card:last-child{margin-bottom:0}
.spark{display:flex;align-items:flex-end;gap:.5rem;height:7rem;margin:.4rem 0 .5rem}
.spark i{flex:1;min-height:4px;border-radius:7px 7px 3px 3px;background:color-mix(in srgb,var(--ac) 28%,transparent);transition:background .2s}
.spark i:last-child{background:linear-gradient(180deg,var(--ac),var(--ac2))}
.spark i:hover{background:var(--ac)}
.sparkl{display:flex;justify-content:space-between;color:var(--mut);font-size:.8rem}
.big{display:flex;align-items:baseline;gap:.6rem;margin:0 0 .3rem}.big b{font:700 2.2rem/1 "Bricolage Grotesque",sans-serif;letter-spacing:-.03em}.big span{color:var(--mut);font-size:.9rem}
.pipe{display:grid;gap:.75rem;margin:0;padding:0;list-style:none}
.pipe li{display:grid;grid-template-columns:7.5rem 1fr 2rem;align-items:center;gap:.7rem;font-size:.9rem}
.pipe span.l{color:var(--ink);font-weight:500}.pipe b{text-align:right}
.pipe .tr{height:8px;border-radius:8px;background:var(--surface2);border:1px solid var(--line);overflow:hidden}
.pipe .tr i{display:block;height:100%;border-radius:8px;background:var(--ac)}
.pipe .w i{background:#E8A33D}.pipe .g i{background:#1DB76F}.pipe .b i{background:#E5484D}
.hl{display:grid;gap:.2rem;margin:0;padding:0;list-style:none}
.hl li{display:flex;gap:.75rem;align-items:flex-start;padding:.6rem .1rem;border-bottom:1px solid var(--line)}.hl li:last-child{border-bottom:0}
.hl .i{margin-top:.2rem}.hl .ok .i{color:var(--ok)}.hl .wn .i{color:var(--warn)}.hl .er .i{color:var(--danger)}
.hl b{display:block;font-weight:600}.hl span{color:var(--mut);font-size:.88rem}
.ql{display:grid;grid-template-columns:1fr 1fr;gap:.6rem}
.ql a{display:flex;align-items:center;gap:.6rem;padding:.7rem .8rem;border-radius:12px;border:1px solid var(--line);background:var(--surface2);color:var(--ink);font-weight:600;font-size:.9rem;text-decoration:none;transition:border-color .2s,color .2s}
.ql a:hover{border-color:var(--ac);color:var(--ac)}.ql .i{color:var(--ac)}
.seg{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem}
.seg a{display:inline-flex;gap:.45rem;align-items:center;padding:.4rem .9rem;border-radius:99px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-size:.88rem;font-weight:600;text-decoration:none;transition:border-color .2s}
.seg a:hover{border-color:var(--ac)}.seg a.on{background:var(--ac);border-color:var(--ac);color:var(--on)}.seg b{font-weight:600;opacity:.65}
.dd{max-width:42rem}.dd .msg{margin:.2rem 0 .8rem;padding:.8rem 1rem;border-radius:12px;background:var(--surface2);border:1px solid var(--line);white-space:normal;line-height:1.6}
.dd form{display:grid;gap:.5rem;margin-top:.4rem}.dd label{margin:.4rem 0 .2rem}
.pre{color:var(--mut);font-size:.88rem;max-width:34rem;white-space:normal}

/* ---------- Connexion ---------- */
body.l{display:grid;place-items:center;min-height:100vh;padding:1.5rem;background:radial-gradient(60rem 30rem at 15% -10%,color-mix(in srgb,var(--ac) 22%,transparent),transparent 60%),radial-gradient(50rem 30rem at 100% 110%,color-mix(in srgb,var(--ac2) 18%,transparent),transparent 60%),var(--bg)}
.login{width:min(26rem,100%);padding:0;margin:0;max-width:26rem}
.lb{display:grid;justify-items:center;gap:.5rem;margin-bottom:1.4rem;text-align:center}.lb img{height:52px;width:auto}.lb b{font:700 1.2rem "Bricolage Grotesque",sans-serif}.lb small{font-size:.9rem}
.login h1{font-size:1.25rem;margin:0 0 1rem;text-align:center}
.login .card{padding:1.7rem;box-shadow:var(--sh),0 40px 80px -40px rgba(11,92,255,.5)}
.login .btn{width:100%}.login form>.bar{display:block;border:0;padding:0}

/* ---------- Palette de commandes ---------- */
.pal{margin:12vh auto 0;width:min(34rem,calc(100vw - 2rem));padding:0;border:1px solid var(--line);border-radius:18px;background:var(--surface);color:var(--ink);box-shadow:0 40px 90px -30px rgba(0,0,0,.6)}
.pal::backdrop{background:rgba(3,7,20,.55);backdrop-filter:blur(3px)}
.pal input{border:0;border-bottom:1px solid var(--line);border-radius:18px 18px 0 0;padding:1rem 1.2rem;font-size:1rem}.pal input:focus{box-shadow:none}
.pal ul{list-style:none;margin:0;padding:.4rem;max-height:20rem;overflow:auto}
.pal li a{display:flex;align-items:center;gap:.7rem;padding:.65rem .8rem;border-radius:10px;color:var(--ink);text-decoration:none;font-weight:500}
.pal li a:hover,.pal li a.sel{background:var(--soft);color:var(--ac)}.pal li small{margin-left:auto}
.pal p{margin:0;padding:1.2rem;text-align:center;color:var(--mut)}

/* ---------- Adaptatif ---------- */
@media(max-width:1180px){.g2{grid-template-columns:1fr}.kbd-btn{min-width:0}.kbd-btn span,.kbd-btn kbd{display:none}.kbd-btn{width:40px;padding:0;justify-content:center}.usr-chip span{display:none}.usr-chip{padding:0 .35rem}}
@media(max-width:900px){
  .mw{margin-left:0}.side{transform:translateX(-100%)}.side.open{transform:none;box-shadow:0 0 60px rgba(0,0,0,.5)}
  #menu{display:inline-grid}.top{padding:.6rem 1rem}main{padding:1.3rem 1rem 1.5rem}.vis span{display:none}.vis{width:40px;padding:0;justify-content:center}
}
@media(max-width:700px){.row{grid-template-columns:1fr}.ql{grid-template-columns:1fr}.pipe li{grid-template-columns:6rem 1fr 1.6rem}.hero{padding:1.3rem}.card{padding:1.1rem}}
/* ---------- Onglets multilingues & Éditeur des textes du site ---------- */
.lang-tabs{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;padding:.65rem .8rem;margin:0 0 1.1rem;border-radius:14px;background:var(--surface2);border:1px solid var(--line)}
.lang-tab{display:inline-flex;align-items:center;gap:.45rem;padding:.45rem .85rem;border-radius:10px;border:1px solid transparent;background:transparent;color:var(--mut);font-size:.86rem;font-weight:600;text-decoration:none;transition:all .16s ease}
.lang-tab:hover{background:var(--surface);color:var(--ink);border-color:var(--line)}
.lang-tab.on{background:var(--surface);color:var(--ac);border-color:var(--ac);box-shadow:0 2px 10px -4px rgba(11,92,255,.25)}
.lang-tab .ldot{width:7px;height:7px;border-radius:50%;background:var(--line)}
.lang-tab .ldot.ok{background:var(--ok)}
.lang-tabs .lang-manage{margin-left:auto;font-size:.8rem;color:var(--mut);text-decoration:none;display:inline-flex;align-items:center;gap:.3rem;padding:.35rem .6rem;border-radius:8px}
.lang-tabs .lang-manage:hover{color:var(--ac);background:var(--soft)}
.sec-pills{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem}
.sec-pill{display:inline-flex;align-items:center;gap:.4rem;padding:.48rem .85rem;border-radius:99px;border:1px solid var(--line);background:var(--surface);color:var(--mut);font-size:.83rem;font-weight:600;text-decoration:none;transition:all .15s}
.sec-pill:hover{border-color:var(--ac);color:var(--ink)}
.sec-pill.on{background:var(--ac);border-color:var(--ac);color:var(--on)}
.ref-fr{display:block;margin:.22rem 0 .55rem;padding:.35rem .6rem;border-left:2px solid var(--ac);background:var(--surface2);border-radius:0 8px 8px 0;font-size:.79rem;color:var(--mut)}
.txt-grp{padding:1.1rem;border-radius:12px;border:1px solid var(--line);background:var(--surface2);margin:0 0 1rem}
.txt-grp h3{margin:0 0 .85rem;font-size:.98rem;color:var(--ink)}
.offer-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:.85rem;margin-top:.75rem}
.offer-box{padding:.9rem;border-radius:12px;background:var(--surface);border:1px solid var(--line)}
.offer-box h4{margin:0 0 .6rem;font-size:.9rem;display:flex;align-items:center;justify-content:space-between;gap:.4rem}
CSS;

// Gabarit : barre latérale groupée, barre du haut, notifications, palette de commandes (Ctrl+K).
function head(string $t, string $on = '', string $sub = ''): void {
  $groups = [
    'Pilotage' => [
      'index'      => ['Tableau de bord',     '/admin/index.php',            'home'],
      'requests'   => ['Demandes de devis',   '/admin/contact-requests.php', 'inbox'],
      'careers'    => ['Carrières & RH',      '/admin/careers.php',          'briefcase'],
      'newsletter' => ['Newsletter',          '/admin/newsletter.php',       'mail'],
    ],
    'Contenu' => [
      'texts'        => ['Textes & prix du site', '/admin/texts.php',        'edit'],
      'articles'     => ['Articles',              '/admin/articles.php',     'doc'],
      'equipe'       => ['Équipe & auteurs',      '/admin/equipe.php',       'users'],
      'realisations' => ['Réalisations',          '/admin/realisations.php', 'image'],
      'pages'        => ['Pages',                 '/admin/pages.php',        'layers'],
      'maillage'     => ['Maillage interne',      '/admin/maillage.php',     'globe'],
      'clients'      => ['Logos clients',         '/admin/clients.php',      'users'],
    ],
    'Configuration' => [
      'languages' => ['Langues (Multilingue)', '/admin/languages.php', 'globe'],
      'users'     => ['Comptes utilisateurs',  '/admin/users.php',     'user'],
      'catalog'   => ['Services et tarifs',    '/admin/catalog.php',   'tag'],
      'settings'  => ['Coordonnées et accès',  '/admin/settings.php',  'cog'],
      'security'  => ['Double authentification', '/admin/security.php', 'shield'],
    ],
  ];
  $me = current_admin();
  $in = !empty($_SESSION['ok']) && $me !== null; $GLOBALS['__adm_in'] = $in;
  $newReq  = $in ? admin_new_requests() : 0;
  $newApps = $in ? admin_new_applications() : 0;
  $group = ''; $label = $t; $pal = [];
  foreach ($groups as $g => $items) foreach ($items as $k => [$l, $u, $ic]) { $pal[] = ['l'=>$l, 'u'=>PVS_BASE.$u, 'g'=>$g]; if ($k === $on) { $group = $g; $label = $l; } }
  foreach ([['Nouvelle offre d’emploi', '/admin/careers.php?tab=offers&new=1'], ['Consulter les candidatures RH', '/admin/careers.php?tab=applications'], ['Modifier les textes et prix du site', '/admin/texts.php'], ['Gérer les langues (Multilingue)', '/admin/languages.php'], ['Ajouter un utilisateur', '/admin/users.php?new=1'], ['Nouvel article', '/admin/articles.php?new=1'], ['Nouvelle page', '/admin/pages.php?new=1'], ['Nouvelle réalisation', '/admin/realisations.php?new=1'], ['Ajouter un logo client', '/admin/clients.php?new=1']] as [$l, $u]) $pal[] = ['l'=>$l, 'u'=>PVS_BASE.$u, 'g'=>'Créer'];
  $pal[] = ['l'=>'Voir le site', 'u'=>PVS_BASE.'/', 'g'=>'Site'];
  $pubLg = admin_public_lang();
  $admLang = (!$in && in_array($pubLg, ['en', 'it'], true)) ? $pubLg : 'fr';
  ?>
<!doctype html><html lang="<?= h($admLang) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="color-scheme" content="light dark">
<title><?= h($t) ?> · Administration</title>
<link rel="stylesheet" href="/assets/css/fonts.css?v=<?= filemtime(PUBLIC_PATH.'/assets/css/fonts.css') ?>">
<?php if ($on === 'articles' || $on === 'pages' || $on === 'realisations'): ?>
<link rel="stylesheet" href="/assets/vendor/quill/quill.snow.css?v=<?= filemtime(PUBLIC_PATH.'/assets/vendor/quill/quill.snow.css') ?>">
<link rel="stylesheet" href="/assets/css/admin-editor.css?v=<?= filemtime(PUBLIC_PATH.'/assets/css/admin-editor.css') ?>">
<?php endif; ?>
<script<?= Security::nonceAttr() ?>>try{var __t=localStorage.getItem('pvs-admin-theme');document.documentElement.dataset.theme=__t||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')}catch(e){}</script>
<style><?= ADMIN_CSS ?></style></head><body<?= $in ? '' : ' class="l"' ?>>
<?php if ($f = flash()): ?><div class="toasts"><div class="toast<?= $f[1] === 'err' ? ' err' : '' ?>" role="status"><?= aico($f[1] === 'err' ? 'alert' : 'check') ?><p><?= h($f[0]) ?></p><button type="button" aria-label="Fermer">×</button></div></div><?php endif; ?>
<?php if ($in): ?><div class="app">
<aside class="side" id="side" aria-label="Navigation de l’administration">
  <a class="brand" href="/admin/index.php"><img src="/assets/img/logo-mark-dark.png" alt=""><span><b>Prime Vision</b><small>Administration</small></span></a>
  <nav>
  <?php foreach ($groups as $g => $items): ?><p class="gh"><?= h($g) ?></p>
    <?php foreach ($items as $k => [$l, $u, $ic]): ?><a class="nl<?= $k === $on ? ' on' : '' ?>" href="<?= $u ?>"<?= $k === $on ? ' aria-current="page"' : '' ?>><?= aico($ic) ?><span><?= h($l) ?></span><?php if ($k === 'requests' && $newReq > 0): ?><span class="bd" title="Nouvelles demandes"><?= $newReq ?></span><?php elseif ($k === 'careers' && $newApps > 0): ?><span class="bd" title="Nouvelles candidatures"><?= $newApps ?></span><?php endif; ?></a><?php endforeach; ?>
  <?php endforeach; ?>
  </nav>
  <div class="foot">
    <?php if ($me): ?><a class="side-usr" href="/admin/users.php?edit=<?= (int)$me['id'] ?>" title="Modifier mon profil"><span class="usr-av"><?= h($me['initials']) ?></span><div><b><?= h($me['full_name']) ?></b><small><?= h($me['email']) ?></small></div></a><?php endif; ?>
    <a class="nl" href="/" target="_blank" rel="noopener"><?= aico('ext') ?><span>Voir le site</span></a>
    <form method="post" action="/admin/logout.php"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="nl" type="submit"><?= aico('out') ?><span>Se déconnecter</span></button></form>
  </div>
</aside>
<div class="scrim" hidden></div>
<div class="mw">
<header class="top">
  <button type="button" class="ib" id="menu" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="side"><?= aico('menu') ?></button>
  <div class="crumb"><?= $group !== '' ? '<span>'.h($group).'</span><i aria-hidden="true">/</i>' : '' ?><b><?= h($label) ?></b></div>
  <span class="sp"></span>
  <button type="button" class="kbd-btn" id="open-pal" aria-label="Rechercher une page ou une action"><?= aico('search') ?><span>Aller à…</span><kbd>Ctrl K</kbd></button>
  <button type="button" class="ib" id="theme" aria-label="Changer de thème"><span class="moon"><?= aico('moon') ?></span><span class="sun"><?= aico('sun') ?></span></button>
  <a class="vis" href="/" target="_blank" rel="noopener"><?= aico('ext') ?><span>Voir le site</span></a>
  <?php if ($me): ?><a class="usr-chip" href="/admin/users.php?edit=<?= (int)$me['id'] ?>" title="<?= h($me['full_name'].' · '.$me['email']) ?>"><i class="usr-av"><?= h($me['initials']) ?></i><span><?= h($me['first_name'] !== '' ? $me['first_name'] : $me['full_name']) ?></span></a><?php endif; ?>
  <form method="post" action="/admin/logout.php"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button type="submit" class="vis out-top" title="Se déconnecter"><?= aico('out') ?><span>Se déconnecter</span></button></form>
</header>
<main>
<?php else: ?><main class="login"><div class="lb"><img src="/assets/img/logo-mark.png" alt=""><b>Prime Vision Solutions</b><small><?= match ($admLang) { 'en' => 'Administration portal', 'it' => 'Portale di amministrazione', default => 'Espace d’administration' } ?></small></div>
<?php endif; ?>
<div class="ph"><h1><?= h($t) ?></h1><?= $sub !== '' ? '<p>'.h($sub).'</p>' : '' ?></div>
<?php
  $GLOBALS['__adm_pal'] = $pal;
}

function foot(): void {
  $in = !empty($GLOBALS['__adm_in']);
  $pal = json_encode($GLOBALS['__adm_pal'] ?? [], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
  echo '</main>';
  if ($in) echo '<p class="pf">Prime Vision Solutions · Administration · '.date('Y').'</p></div></div>';
  ?>
<script<?= Security::nonceAttr() ?>>
(()=>{
const $=(s,r=document)=>[...r.querySelectorAll(s)],root=document.documentElement;
// Thème clair / sombre
const th=document.getElementById('theme');
th&&th.addEventListener('click',()=>{const t=root.dataset.theme==='dark'?'light':'dark';root.dataset.theme=t;try{localStorage.setItem('pvs-admin-theme',t)}catch(e){}});
// Menu mobile
const side=document.getElementById('side'),mb=document.getElementById('menu'),sc=document.querySelector('.scrim');
if(side&&mb){const tog=o=>{side.classList.toggle('open',o);sc.hidden=!o;mb.setAttribute('aria-expanded',String(o))};
  mb.addEventListener('click',()=>tog(!side.classList.contains('open')));sc.addEventListener('click',()=>tog(false));
  addEventListener('keydown',e=>{if(e.key==='Escape')tog(false)})}
// Notifications
$('.toast').forEach(t=>{const x=()=>{t.classList.add('out');setTimeout(()=>t.remove(),400)};setTimeout(x,5500);t.querySelector('button').onclick=x});
// Étiquettes d'état : couleur selon le libellé
const C={ok:['publié','publiée','confirmé','gagnée','actif'],warn:['brouillon','masqué','en attente','en cours'],info:['programmé','nouvelle','devis envoyé','code'],bad:['perdue','spam','désinscrit']};
$('.tag').forEach(t=>{if(/\bt-/.test(t.className))return;const s=t.textContent.trim().toLowerCase();for(const k in C)if(C[k].includes(s)){t.classList.add('t-'+k);break}});
// Filtre instantané sur les longs tableaux
$('main table').forEach(tb=>{const rows=$('tr',tb).filter(r=>r.querySelector('td'));if(rows.length<8||tb.dataset.nofilter!==undefined)return;
  const w=document.createElement('div');w.className='tsearch';w.innerHTML='<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" placeholder="Filtrer ce tableau…" aria-label="Filtrer ce tableau">';
  tb.before(w);const inp=w.querySelector('input');
  inp.addEventListener('input',()=>{const q=inp.value.trim().toLowerCase();rows.forEach(r=>r.hidden=q&&!r.textContent.toLowerCase().includes(q))})});
// Compteur de caractères (hors champs équipés du compteur SEO enrichi)
$('textarea[maxlength]:not([data-no-cc])').forEach(t=>{const c=document.createElement('div');c.className='cc';t.after(c);const u=()=>c.textContent=t.value.length+' / '+t.maxLength;t.addEventListener('input',u);u()});
// Afficher / masquer les champs mot de passe
$('.pw-tog').forEach(b=>b.addEventListener('click',()=>{const i=b.parentElement.querySelector('input');if(!i)return;const s=i.type==='password',lg=root.lang||'fr';i.type=s?'text':'password';b.textContent=s?(lg==='en'?'Hide':(lg==='it'?'Nascondi':'Masquer')):(lg==='en'?'Show':(lg==='it'?'Mostra':'Afficher'))}));
// Aperçu des images avant envoi
$('input[type=file][accept*=image]').forEach(i=>{const b=document.createElement('div');b.className='pv';i.after(b);
  i.addEventListener('change',()=>{b.replaceChildren(...[...i.files].slice(0,12).map(f=>{const m=document.createElement('img');m.src=URL.createObjectURL(f);m.alt='';return m}))})});
// Palette « Aller à… » (Ctrl/⌘ + K)
const items=<?= $pal ?>;const open=document.getElementById('open-pal');
if(open&&items.length&&window.HTMLDialogElement){const d=document.createElement('dialog');d.className='pal';d.setAttribute('aria-label','Aller à');
  d.innerHTML='<input type="search" placeholder="Aller à une page ou créer…" aria-label="Rechercher"><ul></ul>';document.body.append(d);
  const inp=d.querySelector('input'),ul=d.querySelector('ul');let sel=0,cur=[];
  const draw=()=>{const q=inp.value.trim().toLowerCase();cur=items.filter(x=>!q||(x.l+' '+x.g).toLowerCase().includes(q));sel=Math.min(sel,Math.max(0,cur.length-1));
    if(!cur.length){const p=document.createElement('p');p.textContent='Aucun résultat.';ul.replaceChildren(p);return}
    ul.replaceChildren(...cur.map((x,i)=>{const li=document.createElement('li'),a=document.createElement('a'),sm=document.createElement('small');
      a.href=x.u;if(i===sel)a.className='sel';sm.textContent=x.g;a.append(document.createTextNode(x.l),sm);li.appendChild(a);return li}))};
  const show=()=>{inp.value='';sel=0;draw();d.showModal();inp.focus()};
  open.addEventListener('click',show);
  addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();d.open?d.close():show()}});
  inp.addEventListener('input',()=>{sel=0;draw()});
  inp.addEventListener('keydown',e=>{if(e.key==='ArrowDown'){e.preventDefault();sel=Math.min(cur.length-1,sel+1);draw()}else if(e.key==='ArrowUp'){e.preventDefault();sel=Math.max(0,sel-1);draw()}else if(e.key==='Enter'&&cur[sel]){location.href=cur[sel].u}});
  d.addEventListener('click',e=>{if(e.target===d)d.close()})}
})();
</script>
<?php if (!empty($GLOBALS['__adm_has_editor'])): ?>
<script src="/assets/vendor/quill/quill.js?v=<?= filemtime(PUBLIC_PATH.'/assets/vendor/quill/quill.js') ?>"></script>
<script src="/assets/js/admin-editor.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/admin-editor.js') ?>"></script>
<?php endif; ?>
</body></html>
<?php }

// Barre d'onglets de langues (Français + toute langue activée dans /admin/languages.php).
function admin_lang_tabs(string $currentLang, callable $urlBuilder, array $doneLangs = [], bool $showWhenSingle = false): void {
  $active = pvs_active_languages();
  if (!$showWhenSingle && count($active) <= 1) return;
  echo '<div class="lang-tabs" role="tablist" aria-label="Langue d’édition">';
  foreach ($active as $code => $meta) {
    $isOn = ($code === $currentLang);
    $hasDone = ($code === 'fr') || in_array($code, $doneLangs, true);
    $natLbl = (string)($meta['native_label'] ?? $meta['native'] ?? $meta['label']);
    echo '<a class="lang-tab'.($isOn ? ' on' : '').'" role="tab" aria-selected="'.($isOn ? 'true' : 'false').'" href="'.h((string)$urlBuilder($code)).'">'
      .pvs_flag_svg($code, 18)
      .'<span>'.h($meta['label']).($natLbl !== $meta['label'] ? ' ('.h($natLbl).')' : '').'</span>'
      .(!empty($doneLangs) ? '<i class="ldot'.($hasDone ? ' ok' : '').'" title="'.($hasDone ? 'Traduit' : 'À traduire').'"></i>' : '')
      .'</a>';
  }
  echo '<a class="lang-manage" href="/admin/languages.php">'.aico('globe').'<span>'.(count($active) > 1 ? 'Gérer les langues' : '+ Activer une langue').'</span></a>';
  echo '</div>';
}

// Jauge + compteur temps réel pour les champs SEO (h1, title, desc).
function seo_counter_html(string $key): string {
  $GLOBALS['__adm_has_editor'] = true;
  return '<div class="seo-meter" data-seo-counter="'.h($key).'">'
    .'<div class="seo-meter-row"><span class="seo-meter-status" id="seo-st-'.h($key).'">—</span><strong id="seo-cnt-'.h($key).'">0 car.</strong></div>'
    .'<div class="seo-meter-bar" aria-hidden="true"><i id="seo-bar-'.h($key).'"></i></div>'
    .'</div>';
}

// Composant d'aperçu Google SERP + Partage Social Open Graph en direct (repris et enrichi depuis l'audit).
function seo_preview_panel(string $urlPrefix, array $cur, string $coverImgUrl = ''): void {
  $GLOBALS['__adm_has_editor'] = true;
  $slugSample = ($cur['slug'] ?? '') !== '' ? $cur['slug'] : 'votre-adresse';
  $crumbSep   = $urlPrefix === '/blog/' ? ' › blog › ' : ($urlPrefix === '/realisations/' ? ' › realisations › ' : ' › ');
  $effTitle   = ($cur['title'] ?? '') !== '' ? $cur['title'] : ((($cur['h1'] ?? '') !== '') ? mb_substr((string)$cur['h1'], 0, 60).' | Prime Vision' : 'Titre de votre publication | Prime Vision');
  $effDesc    = ($cur['desc'] ?? '') !== '' ? $cur['desc'] : 'Saisissez un résumé attractif de 115 à 160 caractères pour inciter les internautes à cliquer depuis les résultats Google…';
  ?>
  <div class="adm-serp-box" data-serp-preview data-url-prefix="<?= h($urlPrefix) ?>">
    <div class="adm-serp-head">
      <h3><?= aico('search') ?> Aperçu en direct dans Google &amp; Réseaux sociaux</h3>
      <div class="adm-serp-tabs" role="tablist" aria-label="Mode d’aperçu">
        <button type="button" class="adm-serp-tab is-active" role="tab" aria-selected="true" data-serp-tab="serp">Résultat Google</button>
        <button type="button" class="adm-serp-tab" role="tab" aria-selected="false" data-serp-tab="og">Partage LinkedIn / Social</button>
      </div>
    </div>

    <div id="adm-pane-serp">
      <div class="adm-serp-card">
        <div class="adm-serp-site">
          <span class="adm-serp-fav" aria-hidden="true">P</span>
          <div>
            <strong>Prime Vision Solutions</strong>
            <span id="adm-serp-url">https://primevisionsolutions.fr<?= h($crumbSep.$slugSample) ?></span>
          </div>
        </div>
        <h4 class="adm-serp-title" id="adm-serp-title"><?= h($effTitle) ?></h4>
        <p class="adm-serp-desc" id="adm-serp-desc"><?= h($effDesc) ?></p>
      </div>
      <div class="adm-serp-summary">
        <span>Balise <code>&lt;title&gt;</code> effective : <strong id="adm-sum-tlen"><?= mb_strlen($effTitle) ?> car.</strong> <small>(idéal : 35–62)</small></span>
        <span>Méta-description : <strong id="adm-sum-dlen"><?= mb_strlen((string)($cur['desc'] ?? '')) ?> car.</strong> <small>(idéal : 115–160)</small></span>
      </div>
    </div>

    <div id="adm-pane-og" hidden>
      <div class="adm-og-card">
        <div class="adm-og-media" id="adm-og-media">
          <?php if ($coverImgUrl !== ''): ?>
            <img src="<?= h($coverImgUrl) ?>" alt="">
          <?php else: ?>
            <span class="adm-og-placeholder">Aperçu image Open Graph (1200×630)</span>
          <?php endif; ?>
        </div>
        <div class="adm-og-body">
          <small>primevisionsolutions.fr</small>
          <strong id="adm-og-title"><?= h(($cur['h1'] ?? '') ?: $effTitle) ?></strong>
          <p id="adm-og-desc"><?= h($effDesc) ?></p>
        </div>
      </div>
    </div>
  </div>
<?php }

// Éditeur riche propulsé par Quill 2 (sans execCommand) + bascule Code HTML + statistiques temps réel.
function editor(string $html): void {
  $GLOBALS['__adm_has_editor'] = true; ?>
<label for="ed">Contenu de la publication</label>
<div class="pvs-ed-wrap" data-pvs-quill>
  <div id="ed-toolbar" class="pvs-ed-bar">
    <span class="ql-formats">
      <select class="ql-header" aria-label="Niveau de titre">
        <option value="2">Titre H2</option>
        <option value="3">Sous-titre H3</option>
        <option value="4">Intertitre H4</option>
        <option selected>Paragraphe</option>
      </select>
    </span>
    <span class="ql-formats">
      <button type="button" class="ql-bold" title="Gras (Ctrl+B)"></button>
      <button type="button" class="ql-italic" title="Italique (Ctrl+I)"></button>
      <button type="button" class="ql-underline" title="Souligné (Ctrl+U)"></button>
      <button type="button" class="ql-code" title="Code en ligne"></button>
    </span>
    <span class="ql-formats">
      <button type="button" class="ql-list" value="bullet" title="Liste à puces"></button>
      <button type="button" class="ql-list" value="ordered" title="Liste numérotée"></button>
      <button type="button" class="ql-blockquote" title="Citation"></button>
      <button type="button" class="ql-code-block" title="Bloc de code"></button>
    </span>
    <span class="ql-formats">
      <button type="button" class="ql-link" title="Insérer ou modifier un lien"></button>
      <button type="button" class="pvs-ed-custom-btn" data-ed-action="image-drawer" title="Insérer une image avec texte alternatif">Image</button>
      <button type="button" class="pvs-ed-custom-btn" data-ed-action="insert-table" title="Insérer un tableau 3×3">Tableau</button>
      <button type="button" class="ql-clean" title="Effacer la mise en forme"></button>
    </span>
    <span class="ql-formats">
      <button type="button" class="pvs-ed-custom-btn" data-ed-action="undo" title="Annuler (Ctrl+Z)">↶</button>
      <button type="button" class="pvs-ed-custom-btn" data-ed-action="redo" title="Rétablir (Ctrl+Y)">↷</button>
      <button type="button" class="pvs-ed-custom-btn" data-ed-action="toggle-html" title="Afficher ou modifier le code HTML brut">&lt;/&gt; HTML</button>
    </span>
  </div>

  <div class="pvs-ed-drawer" id="ed-img-drawer" hidden>
    <input type="text" id="ed-img-url" placeholder="URL de l’image (/assets/img/photos/… ou https://…)">
    <input type="text" id="ed-img-alt" placeholder="Description alt (accessibilité &amp; SEO)">
    <button type="button" class="btn sm" id="ed-img-insert">Insérer</button>
    <button type="button" class="btn alt sm" id="ed-img-cancel">Annuler</button>
  </div>

  <div class="pvs-ed-drawer" id="ed-tbl-drawer" hidden>
    <strong>Tableau :</strong>
    <button type="button" class="btn alt sm" data-tbl-act="row-below">+ Ligne</button>
    <button type="button" class="btn alt sm" data-tbl-act="col-right">+ Colonne</button>
    <button type="button" class="btn alt sm" data-tbl-act="del-row">− Ligne</button>
    <button type="button" class="btn alt sm" data-tbl-act="del-col">− Colonne</button>
    <button type="button" class="btn red sm" data-tbl-act="del-table">Supprimer le tableau</button>
  </div>

  <div id="ed" class="pvs-ed-surface"></div>
  <textarea id="src" class="pvs-ed-source" name="body" rows="18" data-no-cc hidden><?= h($html) ?></textarea>

  <div class="pvs-ed-foot">
    <div class="pvs-ed-metrics">
      <span><strong id="ed-stat-words">0</strong> mots</span>
      <span>~<strong id="ed-stat-mins">0</strong> min de lecture</span>
      <span><strong id="ed-stat-h2">0</strong> titres H2</span>
    </div>
    <span class="pvs-ed-toc-hint" id="ed-toc-hint"></span>
  </div>
</div>
<?php }
