<?php
// Réalisations : données (CMS) et petites fonctions d'affichage.
// Stockage : MySQL (clé « realisation:<slug> ») ou JSON de transition (storage/data/realisations/<slug>.json).

function real_all(): array {
  $stored = cms_db_enabled() ? cms_records('realisation:') : cms_records('realisations/');
  $list = [];
  foreach ($stored as $r) {
    if (!is_array($r) || !isset($r['slug'], $r['title'], $r['service'])) continue;
    $r += ['client'=>'','sector'=>'','year'=>'','duration'=>'','summary'=>'','body'=>'','results'=>[],'tech'=>[],'url'=>'','cover'=>'','logo'=>'','gallery'=>[],'date'=>date('Y-m-d'),'draft'=>false];
    $list[$r['slug']] = $r;
  }
  uasort($list, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
  return $list;
}
function real_public(): array { return array_filter(real_all(), fn($r) => empty($r['draft'])); }

function real_img_ok(string $f): bool { return (bool)preg_match('/^r-[a-z0-9-]+-[a-f0-9]{8}\.(jpg|png|webp)$/', $f); }
function real_img_url(string $f): string { return '/assets/img/realisations/'.$f; }
function real_img(string $f, string $alt = '', string $cls = '', bool $lazy = true): string {
  $p = PUBLIC_PATH.'/assets/img/realisations/'.$f;
  if (!real_img_ok($f) || !is_file($p)) return '';
  $sz = @getimagesize($p);
  return '<img class="'.e($cls).'" src="'.real_img_url($f).'" alt="'.e($alt).'"'.($sz ? ' width="'.(int)$sz[0].'" height="'.(int)$sz[1].'"' : '').($lazy ? ' loading="lazy"' : '').' decoding="async">';
}

// Carte cliquable (page /realisations, accueil, réalisations liées).
function real_card(array $r, array $services, $i = 0): string {
  $i = is_int($i) ? $i : 0;
  $svc  = (string)($services[$r['service']][0] ?? '');
  $meta = implode(' · ', array_filter([$r['client'], $r['year']]));
  $media = real_img($r['cover'], '', 'rz-img') ?: vis($r['service'], 'rz-ph');
  return '<div class="rz-item" data-r style="--i:'.($i % 3).'"><a class="rz-card" href="/realisations/'.e($r['slug']).'">'
    .'<span class="rz-media">'.$media.'<span class="rz-chip">'.e($svc).'</span></span>'
    .'<span class="rz-body">'.($meta !== '' ? '<span class="rz-meta">'.e($meta).'</span>' : '')
    .'<h3>'.e($r['title']).'</h3>'.(trim($r['summary']) !== '' ? '<p>'.e($r['summary']).'</p>' : '')
    .'<span class="rz-more">Voir la réalisation<span class="sr"> : '.e($r['title']).'</span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>'
    .'</span></a></div>';
}