<?php
// Réalisations : données (CMS) et petites fonctions d'affichage.
// Stockage : MySQL (clé « realisation:<slug> ») ou JSON de transition (storage/data/realisations/<slug>.json).

function real_all(): array {
  $stored = cms_db_enabled() ? cms_records('realisation:') : cms_records('realisations/');
  $lang = function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr';
  $list = [];
  foreach ($stored as $r) {
    if (!is_array($r) || !isset($r['slug'], $r['title'], $r['service'])) continue;
    $r += ['client'=>'','sector'=>'','year'=>'','duration'=>'','summary'=>'','body'=>'','results'=>[],'tech'=>[],'url'=>'','cover'=>'','logo'=>'','gallery'=>[],'date'=>date('Y-m-d'),'draft'=>false,'type'=>'client','meta_title'=>'','meta_description'=>'','img_alts'=>[]];
    $r['type'] = (($r['type'] ?? 'client') === 'prototype') ? 'prototype' : 'client';
    if ($lang !== 'fr' && function_exists('pvs_entity_translation')) {
      $tr = pvs_entity_translation('realisation', (string)$r['slug'], $lang);
      if (is_array($tr)) {
        foreach (['title','sector','duration','summary','body','meta_title','meta_description'] as $rf) {
          if (!empty($tr[$rf]) && is_string($tr[$rf])) $r[$rf] = $tr[$rf];
        }
        if (!empty($tr['results']) && is_array($tr['results'])) $r['results'] = $tr['results'];
        if (!empty($tr['img_alts']) && is_array($tr['img_alts'])) {
          $r['img_alts'] = array_merge(is_array($r['img_alts']) ? $r['img_alts'] : [], $tr['img_alts']);
        }
      }
    }
    if (function_exists('pvs_strip_markdown_fences')) {
      $r['body']    = pvs_strip_markdown_fences((string)($r['body'] ?? ''));
      $r['summary'] = pvs_strip_markdown_fences((string)($r['summary'] ?? ''));
    }
    $list[$r['slug']] = $r;
  }
  uasort($list, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
  return $list;
}
function real_public(): array { return array_filter(real_all(), fn($r) => empty($r['draft'])); }
function real_is_prototype(array $r): bool { return ($r['type'] ?? 'client') === 'prototype'; }

/**
 * Raccourcit une chaîne à $max caractères maximum sans jamais couper un mot.
 */
function real_short_words(string $text, int $max): string {
  $text = trim((string)preg_replace('/\s+/u', ' ', $text));
  if ($text === '' || $max <= 0) return '';
  if (mb_strlen($text, 'UTF-8') <= $max) return rtrim($text, " ,;:–—-·|");
  $words = preg_split('/\s+/u', $text) ?: [];
  $acc = '';
  foreach ($words as $w) {
    $cand = $acc === '' ? $w : $acc.' '.$w;
    if (mb_strlen($cand, 'UTF-8') > $max) break;
    $acc = $cand;
  }
  if ($acc === '' && isset($words[0])) {
    // Mot composé très long : coupe uniquement sur un trait d'union entier si possible
    $parts = explode('-', $words[0]);
    foreach ($parts as $p) {
      $cand = $acc === '' ? $p : $acc.'-'.$p;
      if (mb_strlen($cand, 'UTF-8') > $max) break;
      $acc = $cand;
    }
  }
  $stopPattern = '/(?:(?:\s+|(?:d’|l’|d\'|l\'|un\'|dell’|dell\'))(?:un|une|des?|du|la|le|les|pour|et|ou|à|au|aux|en|par|sur|avec|dans|for|of|and|the|a|an|to|in|on|with|by|per|di|da|del|della|dei|degli|delle|il|lo|gli|con|su))+$/iu';
  $prev = null;
  while ($acc !== '' && $acc !== $prev) {
    $prev = $acc;
    $acc = rtrim($acc, " ,;:–—-·|");
    $acc = (string)preg_replace('/(?:\s+(?:d’|l’|d\'|l\'|un\'|dell’|dell\'))$/iu', '', $acc);
    $acc = (string)preg_replace($stopPattern, '', $acc);
  }
  return rtrim($acc, " ,;:–—-·|'’");
}

/**
 * Calcule le <title> (et og:title / twitter:title) d'une fiche réalisation :
 * - Si meta_title est renseigné : utilisé tel quel.
 * - Sinon : « Prototype : {titre court} | Prime Vision » (ou « {titre court} | Prime Vision »),
 *   strictement <= 60 caractères sans jamais couper un mot.
 */
function real_seo_title(array $r, ?string $lang = null): string {
  $custom = trim((string)($r['meta_title'] ?? ''));
  if ($custom !== '') return $custom;

  $lang = $lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr');
  $isProto = real_is_prototype($r);
  $suffix = ' | Prime Vision';
  $prefix = '';
  if ($isProto) {
    $prefix = match ($lang) {
      'en'    => 'Prototype: ',
      'it'    => 'Prototipo: ',
      default => 'Prototype : ',
    };
  }
  $budget = 60 - mb_strlen($prefix, 'UTF-8') - mb_strlen($suffix, 'UTF-8');
  $rawTitle = trim((string)($r['title'] ?? ''));
  $short = real_short_words($rawTitle, $budget);
  if ($short === '') {
    $short = match ($lang) {
      'en'    => 'demo project',
      'it'    => 'progetto demo',
      default => 'projet démo',
    };
  } elseif ($isProto && $lang === 'fr') {
    $firstWord = strtok($short, ' ') ?: '';
    if (!preg_match('/^[A-ZÀ-ÖØ-Þ0-9\/]{2,}$/u', $firstWord)) {
      $short = mb_strtolower(mb_substr($short, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($short, 1, null, 'UTF-8');
    }
  }
  return $prefix.$short.$suffix;
}

/**
 * Calcule la meta description d'une fiche réalisation.
 */
function real_seo_desc(array $r, string $svcName = ''): string {
  $custom = trim((string)($r['meta_description'] ?? ''));
  if ($custom !== '') return $custom;
  $sum = trim((string)($r['summary'] ?? ''));
  if ($sum !== '') return function_exists('seo_trim') ? seo_trim($sum, 160) : $sum;
  $fallback = ($svcName !== '' ? $svcName.' : ' : '').trim((string)($r['title'] ?? '')).'.';
  return function_exists('seo_trim') ? seo_trim($fallback, 160) : $fallback;
}

/**
 * Texte alternatif d'une image de réalisation (couverture ou galerie).
 * - Utilise le texte alternatif personnalisé (par nom de fichier ou clé positionnelle #1, #2…)
 * - Sinon génère un texte alternatif non vide : « {Titre du projet} : capture {n} » (localisé EN/IT).
 */
function real_img_alt(array $r, string $file, int $pos = 1, ?string $lang = null): string {
  $pos = max(1, $pos);
  $alts = is_array($r['img_alts'] ?? null) ? $r['img_alts'] : [];
  if ($file !== '' && isset($alts[$file]) && is_string($alts[$file]) && trim($alts[$file]) !== '') {
    return trim($alts[$file]);
  }
  $posKey = '#'.$pos;
  if (isset($alts[$posKey]) && is_string($alts[$posKey]) && trim($alts[$posKey]) !== '') {
    return trim($alts[$posKey]);
  }
  $lang = $lang ?? (function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr');
  $title = trim((string)($r['title'] ?? ''));
  if ($title === '') $title = 'Prime Vision Solutions';
  return match ($lang) {
    'en'    => $title.': screenshot '.$pos,
    'it'    => $title.': schermata '.$pos,
    default => $title.' : capture '.$pos,
  };
}

function real_img_ok(string $f): bool { return (bool)preg_match('/^r-[a-z0-9-]+-[a-f0-9]{8}\.(jpg|png|webp)$/', $f); }
function real_img_url(string $f): string { return '/assets/img/realisations/'.$f; }
function real_img(string $f, string $alt = '', string $cls = '', bool $lazy = true): string {
  $u = real_img_url($f);
  $p = PUBLIC_PATH.$u;
  if (!real_img_ok($f) || !is_file($p)) return '';
  $webpRel = preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $u);
  $hasWebp = ($webpRel && $webpRel !== $u && is_file(PUBLIC_PATH.$webpRel));
  $dimRef  = $hasWebp ? $webpRel : $u;
  $wh = function_exists('img_dims') ? img_dims($dimRef) : '';
  if ($wh === '') {
    $sz = @getimagesize(PUBLIC_PATH.$dimRef) ?: @getimagesize($p);
    $wh = $sz ? ' width="'.(int)$sz[0].'" height="'.(int)$sz[1].'"' : '';
  }
  $load = $lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high" decoding="async"';
  $img = '<img'.($cls !== '' ? ' class="'.e($cls).'"' : '').' src="'.e($u).'" alt="'.e($alt).'"'.$wh.$load.'>';
  if ($hasWebp) {
    return '<picture class="pic-c"><source srcset="'.e($webpRel).'" type="image/webp">'.$img.'</picture>';
  }
  return $img;
}

/**
 * Métadonnées de l'image de partage social (og:image / twitter:image) d'une réalisation :
 * utilise la variante JPEG 1200x630 (-og.jpg) si elle existe sur le disque, sinon conserve le PNG/JPG d'origine.
 * Ne renvoie jamais de fichier WebP.
 *
 * @return array{url:string,mime:string,width:int,height:int}
 */
function real_og_image_meta(string $f): array {
  $origRel = real_img_url($f);
  $origAbs = PUBLIC_PATH.$origRel;
  $ogRel   = (string)preg_replace('/\.(?:png|jpe?g|webp)$/i', '-og.jpg', $origRel);
  if ($ogRel !== '' && $ogRel !== $origRel && is_file(PUBLIC_PATH.$ogRel) && (int)@filesize(PUBLIC_PATH.$ogRel) > 0) {
    return [
      'url'    => $ogRel,
      'mime'   => 'image/jpeg',
      'width'  => 1200,
      'height' => 630,
    ];
  }
  $sz = is_file($origAbs) ? @getimagesize($origAbs) : false;
  $mime = is_array($sz) && !empty($sz['mime']) ? (string)$sz['mime'] : 'image/png';
  // Sécurité : si l'image stockée était en WebP, repli sur l'image OG globale en PNG
  if ($mime === 'image/webp' || str_ends_with(strtolower($origRel), '.webp')) {
    return [
      'url'    => '/assets/img/og-image.png',
      'mime'   => 'image/png',
      'width'  => 1200,
      'height' => 630,
    ];
  }
  return [
    'url'    => $origRel,
    'mime'   => $mime,
    'width'  => is_array($sz) && !empty($sz[0]) ? (int)$sz[0] : 1200,
    'height' => is_array($sz) && !empty($sz[1]) ? (int)$sz[1] : 630,
  ];
}

/**
 * Enveloppe dans <picture class="pic-c"> les éventuelles balises <img> de /assets/img/realisations/
 * insérées dans le corps HTML d'une réalisation lorsqu'un fichier .webp existe sur le disque.
 */
function real_body_with_webp(string $html): string {
  if ($html === '' || !str_contains($html, '/assets/img/realisations/')) return $html;
  return (string)preg_replace_callback(
    '~<picture\b[^>]*>.*?</picture>(*SKIP)(*F)|<img\b[^>]*\bsrc=(["\'])(/assets/img/realisations/r-[a-z0-9-]+-[a-f0-9]{8}\.(?:png|jpe?g))\1[^>]*>~isu',
    static function (array $m): string {
      $imgTag = $m[0];
      $srcRel = $m[2];
      $webpRel = (string)preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $srcRel);
      if ($webpRel === '' || $webpRel === $srcRel || !is_file(PUBLIC_PATH.$webpRel)) {
        return $imgTag;
      }
      if (!preg_match('/\bloading=/i', $imgTag)) {
        $imgTag = (string)preg_replace('/\s*\/?>$/', ' loading="lazy" decoding="async">', $imgTag);
      }
      return '<picture class="pic-c"><source srcset="'.e($webpRel).'" type="image/webp">'.$imgTag.'</picture>';
    },
    $html
  );
}

// Carte cliquable (page /realisations, accueil, réalisations liées).
function real_card(array $r, array $services, $i = 0): string {
  $i = is_int($i) ? $i : 0;
  $svc  = (string)($services[$r['service']][0] ?? '');
  $isProto = real_is_prototype($r);
  $protoLabel = function_exists('t') ? t('rzp.proto_badge', 'Prototype') : 'Prototype';
  $meta = implode(' · ', array_filter([$isProto ? $protoLabel : $r['client'], $r['year']]));
  $coverAlt = real_img_alt($r, (string)($r['cover'] ?? ''), 1);
  $media = real_img($r['cover'], $coverAlt, 'rz-img') ?: vis($r['service'], 'rz-ph', $r['title']);
  return '<div class="rz-item" data-r style="--i:'.($i % 3).'"><a class="rz-card" href="/realisations/'.e($r['slug']).'">'
    .'<span class="rz-media">'.$media.'<span class="rz-chip">'.e($svc).'</span>'.($isProto ? '<span class="rz-proto-badge">'.e($protoLabel).'</span>' : '').'</span>'
    .'<span class="rz-body">'.($meta !== '' ? '<span class="rz-meta">'.e($meta).'</span>' : '')
    .'<h3>'.e($r['title']).'</h3>'.(trim($r['summary']) !== '' ? '<p>'.e($r['summary']).'</p>' : '')
    .'<span class="rz-more">'.e(t('rzp.card_more')).'<span class="sr"> : '.e($r['title']).'</span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>'
    .'</span></a></div>';
}