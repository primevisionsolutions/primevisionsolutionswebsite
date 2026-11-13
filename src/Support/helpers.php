<?php
// Fonctions utilitaires partagées (affichage, images, anti-spam, configuration privée).

// Configuration privée (config/app.php ; config/app.local.php en local). Jamais publique.
function app_config(): array {
  static $c = null;
  if ($c !== null) return $c;
  $f = CONFIG_PATH.(function_exists('pvs_is_local') && pvs_is_local() ? '/app.local.php' : '/app.php');
  $c = is_file($f) ? require $f : [];
  return $c = is_array($c) ? $c : [];
}

// Adresses déjà prises par les routes du site : une page créée dans /admin ne peut pas les utiliser.
function route_reserved(string $s): bool {
  static $r = null;
  $r ??= array_map(fn($p) => trim($p, '/'), array_keys(require CONFIG_PATH.'/routes.php'));
  return in_array($s, $r, true);
}

// Échappement HTML
if (!function_exists('e')) {
  function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
function svg(string $n, string $cls = ''): string {
  $f = PUBLIC_PATH.'/assets/img/'.$n.'.svg';
  if (!is_file($f)) return '';
  return preg_replace('/^<svg/', '<svg class="'.$cls.'" aria-hidden="true" focusable="false"', file_get_contents($f), 1);
}
// Dimensions intrinsèques d'une image publique (mises en cache en mémoire pour éviter tout CLS).
function img_dims(string $relPath): string {
  static $cache = [];
  if (isset($cache[$relPath])) return $cache[$relPath];
  $full = PUBLIC_PATH.$relPath;
  $sz = is_file($full) ? @getimagesize($full) : false;
  return $cache[$relPath] = ($sz && !empty($sz[0]) && !empty($sz[1]))
    ? ' width="'.(int)$sz[0].'" height="'.(int)$sz[1].'"'
    : '';
}
function photo(string $n, string $alt = '', string $cls = '', bool $lazy = true): string {
  if ($n === '') return '';
  $webp = "/assets/img/photos/$n.webp";
  $hasWebp = is_file(PUBLIC_PATH.$webp);
  $fallback = '';
  foreach (['jpg','png','webp'] as $ext) {
    $cand = "/assets/img/photos/$n.$ext";
    if (is_file(PUBLIC_PATH.$cand)) { $fallback = $cand; break; }
  }
  if ($fallback === '') return '';
  $wh = img_dims($fallback);
  $load = $lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high" decoding="async"';
  $cAttr = trim($cls.' photo');
  $img = '<img class="'.e($cAttr).'" src="'.e($fallback).'" alt="'.e($alt).'"'.$wh.$load.'>';
  if ($hasWebp && $fallback !== $webp) {
    return '<picture class="pic-c"><source srcset="'.e($webp).'" type="image/webp">'.$img.'</picture>';
  }
  return $img;
}
function vis(string $k, string $cls = '', string $alt = ''): string { return photo("svc-$k", $alt, $cls) ?: svg("svc-$k", $cls); }
function parallax_img(string $n, string $par = '-.05'): string {
  $jpg  = "/assets/img/photos/$n.jpg";
  $webp = "/assets/img/photos/$n.webp";
  $wh   = img_dims($jpg);
  $img  = '<img class="bgimg" src="'.e($jpg).'" alt="" aria-hidden="true"'.$wh.' loading="lazy" decoding="async" data-par="'.e($par).'">';
  if (is_file(PUBLIC_PATH.$webp)) {
    return '<picture class="pic-c"><source srcset="'.e($webp).'" type="image/webp">'.$img.'</picture>';
  }
  return $img;
}
function icon(string $n): string {
  $p = ['user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>','tag'=>'<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>','layers'=>'<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>','shield'=>'<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>','bolt'=>'<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>','message'=>'<path d="M4 5h16v11H9l-5 4z"/>','globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>','cart'=>'<path d="M3 4h3l2 11h10l2-8H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>','spark'=>'<path d="M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/>','check'=>'<path d="M5 12l4 4 10-10"/>','smartphone'=>'<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 5h4M12 18.5h.01"/>','database'=>'<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v7c0 1.66 3.58 3 8 3s8-1.34 8-3V5"/><path d="M4 12v7c0 1.66 3.58 3 8 3s8-1.34 8-3v-7"/>','chart'=>'<path d="M3 3v18h18"/><path d="M7 16v-5M12 16V8M17 16v-9"/>'];
  return '<svg class="ico-s" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.($p[$n] ?? '').'</svg>';
}
function social_icon(string $k): string {
  $p = [
   'facebook'  => '<path d="M14 8.5V6.8c0-.8.2-1.3 1.4-1.3H17V2.2C16.7 2.15 15.8 2 14.7 2 12.4 2 10.8 3.4 10.8 6v2.5H8V12h2.8v10H14V12h2.6l.4-3.5z"/>',
   'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.2"/>',
   'linkedin'  => '<path d="M5.2 8.8H2.2V21h3zM3.7 3a1.8 1.8 0 100 3.6A1.8 1.8 0 003.7 3zM21.8 14.1c0-3.3-1.8-5.5-4.7-5.5-1.4 0-2.5.8-3 1.6V8.8h-3V21h3v-6.6c0-1.7.9-2.8 2.3-2.8 1.3 0 2 .9 2 2.8V21h3.4z"/>',
  ];
  return '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false">'.($p[$k] ?? '').'</svg>';
}
/** Coupe un texte au dernier mot entier pour tenir dans $max caractères (titres et méta-descriptions). */
function seo_trim(string $s, int $max, string $ellipsis = '…'): string {
  $s = trim((string)preg_replace('/\s+/u', ' ', $s));
  if (mb_strlen($s) <= $max) return $s;
  $cut = mb_substr($s, 0, $max - mb_strlen($ellipsis) + 1);
  $sp = mb_strrpos($cut, ' ');
  if ($sp !== false && $sp > $max * 0.6) $cut = mb_substr($cut, 0, $sp);
  else $cut = mb_substr($cut, 0, $max - mb_strlen($ellipsis));
  // Pas de titre qui se termine par « pour un », « de la »… : on retire les petits mots en fin de coupe.
  $cut = (string)preg_replace('/(?:\s+(?:un|une|des?|du|la|le|les|pour|et|ou|à|au|aux|en|par|sur|avec|d’|l’|d\'|l\'))+$/iu', '', rtrim($cut, " ,;:–—-·|"));
  return rtrim($cut, " ,;:–—-·|").$ellipsis;
}
function euro(int $n): string { return number_format($n, 0, ',', "\u{202F}").' €'; }

/**
 * Supprime les délimiteurs de blocs de code Markdown bruts (ex. ```html, ```)
 * qu'ils soient sur une ligne seule (^\s*```[a-z]*\s*$) ou encapsulés dans un <p>/<div> Quill.
 */
function pvs_strip_markdown_fences(string $html): string {
  if ($html === '' || !str_contains($html, '```')) return $html;
  // 1. Paragraphes / blocs HTML ne contenant qu'un délimiteur ```lang ou ```
  $html = (string)preg_replace(
    '~<(p|div|span|pre|code)\b[^>]*>(?:\s|&nbsp;|&#160;|&#xA0;|<br\s*/?>)*```[a-zA-Z0-9_-]*(?:\s|&nbsp;|&#160;|&#xA0;|<br\s*/?>)*</\1>~iu',
    '',
    $html
  );
  // 2. Délimiteur en début ou fin immédiate d'un bloc HTML suivi/précédé d'un <br> ou saut de ligne
  $html = (string)preg_replace(
    '~(<(?:p|div)\b[^>]*>)(?:\s|&nbsp;|&#160;)*```[a-zA-Z0-9_-]*(?:\s|&nbsp;|&#160;)*(?:<br\s*/?>|\R)+~iu',
    '$1',
    $html
  );
  $html = (string)preg_replace(
    '~(?:<br\s*/?>|\R)+(?:\s|&nbsp;|&#160;)*```[a-zA-Z0-9_-]*(?:\s|&nbsp;|&#160;)*(</(?:p|div)>)~iu',
    '$1',
    $html
  );
  // 3. Filtre ligne par ligne : retire toute ligne correspondant à ^\s*```[a-z]*\s*$ (et variantes alphanumériques)
  $lines = preg_split('/\r\n|\r|\n/', $html);
  if (is_array($lines)) {
    $kept = [];
    foreach ($lines as $line) {
      $plain = str_replace(["\u{00A0}", '&nbsp;', '&#160;'], ' ', $line);
      if (preg_match('/^\s*```[a-zA-Z0-9_-]*\s*$/u', $plain)) continue;
      $kept[] = $line;
    }
    $html = implode("\n", $kept);
  }
  return trim($html);
}

function turnstile_verify(string $token): bool {
  if ($token === '' || strlen($token) > 2048 || TURNSTILE_SECRET === '') return false;
  $url  = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
  $data = http_build_query(['secret'=>TURNSTILE_SECRET, 'response'=>$token, 'remoteip'=>$_SERVER['REMOTE_ADDR'] ?? '']);
  $res = false;
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    $opts = [
      CURLOPT_POST           => true,
      CURLOPT_POSTFIELDS     => $data,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CONNECTTIMEOUT => 4,
      CURLOPT_TIMEOUT        => 5,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if (defined('CURLPROTO_HTTPS')) $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
    curl_setopt_array($c, $opts);
    $res = curl_exec($c); curl_close($c);
  } else {
    $ctx = stream_context_create([
      'http' => ['method'=>'POST', 'header'=>"Content-Type: application/x-www-form-urlencoded\r\n", 'content'=>$data, 'timeout'=>5],
      'ssl'  => ['verify_peer'=>true, 'verify_peer_name'=>true, 'peer_name'=>'challenges.cloudflare.com'],
    ]);
    $res = @file_get_contents($url, false, $ctx);
  }
  $j = is_string($res) ? json_decode($res, true) : null;
  return is_array($j) && !empty($j['success']);
}
