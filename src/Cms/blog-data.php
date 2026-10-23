<?php
// Blog : chaque article est un fichier dans includes/articles/ (un fichier = un article).
// Pour publier un nouvel article, copiez un fichier existant, changez le 'slug', les textes et la date :
// il apparaît automatiquement dans /blog, dans le sitemap et à l'adresse /blog/<slug>.

require_once __DIR__.'/cms.php';

// Tous les articles (code + tableau de bord), y compris brouillons, masqués et programmés : utilisé par /admin.
function blog_all(): array {
  $list = []; $hidden = cms_json('hidden.json');
  // Articles historiques PHP : conservés pour compatibilité, convertibles depuis l'administration.
  foreach (glob(CONTENT_PATH.'/articles/*.php') ?: [] as $f) {
    $a = include $f;
    if (!is_array($a) || !isset($a['slug'], $a['title'], $a['date'], $a['body'])) continue;
    $a['_src'] = 'code'; $a['draft'] = in_array($a['slug'], $hidden, true); $list[$a['slug']] = $a;
  }
  // Articles éditoriaux depuis MySQL ou JSON de transition.
  $stored = cms_db_enabled() ? cms_records('article:') : cms_records('articles/');
  foreach ($stored as $slug=>$a) {
    if (!isset($a['slug'], $a['title'], $a['date'], $a['body'])) continue;
    $a += ['h1'=>$a['title'], 'desc'=>'', 'cat'=>'Blog', 'keywords'=>[]];
    $a['_src'] = 'admin'; $a['draft'] = !empty($a['draft']); $list[$a['slug']] = $a;
  }
  return $list;
}

// Articles visibles sur le site : ni brouillon ni masqué, date atteinte (une date future programme la publication).
function blog_articles(): array {
  static $list = null;
  if ($list !== null) return $list;
  $list = array_filter(blog_all(), fn($a) => empty($a['draft']) && $a['date'] <= date('Y-m-d'));
  uasort($list, fn($x, $y) => strcmp($y['date'], $x['date']));
  return $list;
}

function blog_date(string $d): string {
  $m = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
  $t = strtotime($d);
  $j = (int)date('j', $t);
  return ($j === 1 ? '1er' : $j).' '.$m[(int)date('n', $t) - 1].' '.date('Y', $t);
}

function blog_html(array $a, array $tarifs, array $slugs): string {
  return $a['body'] instanceof Closure ? ($a['body'])($tarifs, $slugs) : (string)$a['body'];
}

function blog_minutes(string $html): int {
  preg_match_all('/\p{L}+/u', strip_tags($html), $m);
  return max(1, (int)ceil(count($m[0]) / 200));
}

function blog_slug(string $s): string {
  $s = mb_strtolower(strip_tags($s), 'UTF-8');
  $s = strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','’'=>'','\''=>'']);
  return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}
