<?php
// Tableau de bord : fonctions communes (session, protection CSRF, mise en page, nettoyage du HTML).
require_once dirname(__DIR__, 2).'/src/bootstrap.php';

define('ROOT', PUBLIC_PATH);
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store'); header('X-Frame-Options: DENY');
session_name('pvs_admin');
session_set_cookie_params(['path'=>PVS_BASE.'/admin', 'httponly'=>true, 'samesite'=>'Strict', 'secure'=>!empty($_SERVER['HTTPS'])]);
pvs_session_path(); ini_set('session.use_strict_mode', '1'); session_start();

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function p(string $k): string { return trim((string)($_POST[$k] ?? '')); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok(): bool { return hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? '')); }
function go(string $u): void { header('Location: '.(strpos($u, '/') === 0 ? PVS_BASE : '').$u); exit; }
function flash(?string $m = null, string $t = 'ok') {
  if ($m !== null) { $_SESSION['fl'] = [$m, $t]; return null; }
  $f = $_SESSION['fl'] ?? null; unset($_SESSION['fl']); return $f;
}
function ok_slug(string $s): bool { return (bool)preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $s) && strlen($s) <= 80; }
function need_login(): void {
  if (!cms_json('admin.json')) go('/admin/setup.php');
  if (empty($_SESSION['ok'])) go('/admin/login.php');
}
// Adresses que le site utilise déjà : une page du tableau de bord ne peut pas les prendre.
function reserved(string $s): bool {
  global $slugs;
  return in_array($s, array_merge(['admin','assets','includes','data','blog','sitemap','realisations','newsletter','robots','page','article','service','index','404','diagnostic'], array_values($slugs)), true)
    || route_reserved($s) || is_file(ROOT.'/'.$s.'.php') || file_exists(ROOT.'/'.$s);
}

// Ne garde que les balises et attributs sûrs (pas de script, iframe, onclick, javascript:…).
function clean_html(string $html): string {
  $ok = ['p'=>[],'h2'=>[],'h3'=>[],'h4'=>[],'ul'=>[],'ol'=>[],'li'=>[],'strong'=>[],'b'=>[],'em'=>[],'i'=>[],'br'=>[],'hr'=>[],'blockquote'=>[],'code'=>[],'pre'=>[],'div'=>[],'span'=>[],
         'table'=>[],'caption'=>[],'thead'=>[],'tbody'=>[],'tr'=>[],'td'=>[],'th'=>['scope'],'a'=>['href','target','rel'],'img'=>['src','alt','width','height']];
  $d = new DOMDocument(); libxml_use_internal_errors(true);
  $d->loadHTML('<?xml encoding="utf-8"?><div id="r">'.$html.'</div>');
  libxml_clear_errors();
  $root = $d->getElementById('r');
  if (!$root) return '';
  clean_node($root, $ok);
  $out = ''; foreach ($root->childNodes as $c) $out .= $d->saveHTML($c);
  return trim($out);
}
function clean_node(DOMNode $n, array $ok): void {
  foreach (iterator_to_array($n->childNodes) as $c) {
    if ($c->nodeType === XML_COMMENT_NODE) { $n->removeChild($c); continue; }
    if ($c->nodeType !== XML_ELEMENT_NODE) continue;
    $t = strtolower($c->nodeName);
    if (in_array($t, ['script','style','iframe','object','embed','form','link','meta','svg'], true)) { $n->removeChild($c); continue; }
    clean_node($c, $ok);
    if (!isset($ok[$t])) { while ($c->firstChild) $n->insertBefore($c->firstChild, $c); $n->removeChild($c); continue; }
    foreach (iterator_to_array($c->attributes) as $a) {
      $k = strtolower($a->name); $v = trim($a->value);
      $keep = $k === 'class' || in_array($k, $ok[$t], true);
      if ($keep && ($k === 'href' || $k === 'src') && !preg_match('#^(https?:|mailto:|tel:|/|\#)#i', $v)) $keep = false;
      if (!$keep) $c->removeAttribute($a->name);
    }
    if ($t === 'a' && $c->getAttribute('target') === '_blank') $c->setAttribute('rel', 'noopener noreferrer');
  }
}

const ADMIN_CSS = <<<'CSS'
:root{--bg:#F3F6FC;--ink:#0B1530;--mut:#5B6785;--ac:#0A6CFF;--line:#DCE3F1;--danger:#C0262D;--ok:#0E7A4B}
*{box-sizing:border-box}[hidden]{display:none!important}
body{margin:0;font:15px/1.5 system-ui,-apple-system,Segoe UI,sans-serif;background:var(--bg);color:var(--ink);display:flex;min-height:100vh}
aside{width:230px;background:#050B1E;color:#fff;padding:1.2rem .8rem;position:sticky;top:0;height:100vh;flex:none}
aside b{display:block;margin:0 .7rem 1.5rem}
aside a,.lo{display:block;width:100%;color:#C9D3EE;padding:.55rem .7rem;border-radius:8px;text-decoration:none;background:none;border:0;font:inherit;text-align:left;cursor:pointer}
aside a.on,aside a:hover,.lo:hover{background:#12204A;color:#fff}
main{flex:1;padding:2rem;max-width:1000px;min-width:0}
h1{margin:0 0 1.2rem;font-size:1.5rem}h2{font-size:1.1rem;margin:0 0 .6rem}
.card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:1.2rem;margin-bottom:1.2rem}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.6rem;border-bottom:1px solid var(--line);vertical-align:middle}
label{display:block;font-weight:600;margin:.9rem 0 .3rem}small,.mut{color:var(--mut);font-weight:400}
input,select,textarea{width:100%;padding:.6rem;border:1px solid var(--line);border-radius:8px;font:inherit;background:#fff;color:var(--ink)}
input[type=checkbox]{width:auto;margin-right:.5rem}input[readonly]{background:#EEF2FA}
.btn{display:inline-block;background:var(--ac);color:#fff;border:0;border-radius:8px;padding:.5rem 1rem;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
.btn.alt{background:#fff;color:var(--ink);border:1px solid var(--line)}.btn.red{background:var(--danger)}.btn.sm{padding:.25rem .7rem;font-size:.85rem}
.tag{display:inline-block;padding:.1rem .6rem;border-radius:99px;font-size:.78rem;background:#E8EEFB}
.fl{padding:.7rem 1rem;border-radius:8px;margin:0 0 1rem;background:#E3F6EC;color:var(--ok)}.fl.err{background:#FBE7E8;color:var(--danger)}
.row{display:grid;grid-template-columns:1fr 1fr;gap:0 1rem}.bar{display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-top:1.2rem}.bar form{margin:0}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem}.stats b{display:block;font-size:1.8rem}
.tb{display:flex;gap:.3rem;flex-wrap:wrap;margin:.3rem 0}.tb button{padding:.3rem .6rem;border:1px solid var(--line);background:#fff;border-radius:6px;cursor:pointer;font:inherit;font-size:.85rem}
#ed{min-height:340px;border:1px solid var(--line);border-radius:8px;padding:.8rem 1rem;background:#fff;overflow:auto}#ed h2{font-size:1.3rem}#ed img{max-width:100%}
#src{font-family:ui-monospace,monospace;font-size:.85rem}.lg{max-height:40px;max-width:130px;background:#fff;border:1px solid var(--line);border-radius:6px;padding:4px;vertical-align:middle}.thumb{max-width:220px;border-radius:8px;display:block;margin:.4rem 0}
.login{max-width:380px;margin:12vh auto}.login main{padding:0}body.l{display:block}
@media(max-width:760px){body{display:block}aside{width:auto;height:auto;position:static}.row,.stats{grid-template-columns:1fr}main{padding:1rem}}
CSS;

function head(string $t, string $on = ''): void {
  $nav = ['index'=>['Tableau de bord','/admin/index.php'], 'articles'=>['Articles','/admin/articles.php'],'realisations'=>['Réalisations','/admin/realisations.php'], 'pages'=>['Pages','/admin/pages.php'], 'clients'=>['Logos clients','/admin/clients.php'], 'catalog'=>['Services et tarifs','/admin/catalog.php'], 'requests'=>['Demandes de devis','/admin/contact-requests.php'], 'newsletter'=>['Newsletter','/admin/newsletter.php'], 'settings'=>['Coordonnées et accès','/admin/settings.php']];
  $in = !empty($_SESSION['ok']); ?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= h($t) ?> · Administration</title><style><?= ADMIN_CSS ?></style></head><body<?= $in ? '' : ' class="l"' ?>>
<?php if ($in): ?><aside><b>Prime Vision<br><small>Administration</small></b>
<?php foreach ($nav as $k => [$l, $u]): ?><a href="<?= $u ?>"<?= $k === $on ? ' class="on"' : '' ?>><?= $l ?></a><?php endforeach; ?>
<a href="/" target="_blank" rel="noopener">Voir le site ↗</a>
<form method="post" action="/admin/logout.php"><input type="hidden" name="csrf" value="<?= csrf() ?>"><button class="lo">Se déconnecter</button></form></aside><?php endif; ?>
<main<?= $in ? '' : ' class="login"' ?>><h1><?= h($t) ?></h1>
<?php if ($f = flash()): ?><p class="fl<?= $f[1] === 'err' ? ' err' : '' ?>" role="status"><?= h($f[0]) ?></p><?php endif;
}
function foot(): void { echo '</main></body></html>'; }

// Éditeur de texte : barre d'outils + zone d'écriture + bouton « Code HTML ». Le champ envoyé s'appelle « body ».
function editor(string $html): void {
  $btn = [['formatBlock','h2','Titre'],['formatBlock','h3','Sous-titre'],['formatBlock','p','Paragraphe'],['bold','','Gras'],['italic','','Italique'],['insertUnorderedList','','Liste'],['insertOrderedList','','Liste numérotée'],['formatBlock','blockquote','Citation'],['createLink','','Lien'],['unlink','','Retirer le lien'],['insertImage','','Image'],['html','','</> Code HTML']]; ?>
<label for="ed">Contenu</label>
<div class="tb"><?php foreach ($btn as [$c, $v, $l]): ?><button type="button" data-c="<?= $c ?>" data-v="<?= $v ?>"><?= h($l) ?></button><?php endforeach; ?></div>
<div id="ed" contenteditable="true"></div>
<textarea id="src" name="body" rows="18" hidden><?= h($html) ?></textarea>
<script>
(()=>{const ed=document.getElementById('ed'),src=document.getElementById('src'),f=ed.closest('form');
document.execCommand('defaultParagraphSeparator',false,'p');ed.innerHTML=src.value;
document.querySelectorAll('.tb [data-c]').forEach(b=>b.onclick=()=>{const c=b.dataset.c,v=b.dataset.v||null;
if(c==='html'){if(src.hidden){src.value=ed.innerHTML;src.hidden=false;ed.hidden=true}else{ed.innerHTML=src.value;src.hidden=true;ed.hidden=false}return}
if(!src.hidden)return;ed.focus();
if(c==='createLink'||c==='insertImage'){const u=prompt(c==='insertImage'?'Adresse de l’image (https://… ou /assets/…)':'Adresse du lien (https://… ou /page)');if(u)document.execCommand(c,false,u);return}
document.execCommand(c,false,v)});
f.addEventListener('submit',()=>{if(src.hidden)src.value=ed.innerHTML});
const h=f.querySelector('[name=h1]'),s=f.querySelector('[name=slug]');
if(h&&s&&!s.readOnly){let m=false;s.addEventListener('input',()=>m=true);h.addEventListener('input',()=>{if(!m)s.value=h.value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')})}})();
</script>
<?php }
