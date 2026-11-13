<?php
// Blog : sidebar de filtres (recherche, catégories, tri) + composition « bento » avec article à la une.
// Sans JavaScript, tous les articles restent visibles (la sidebar est masquée).
$page = 'blog'; $webType = 'CollectionPage';
$title = t('blg.seo.title');
$desc = t('blg.seo.desc');
$posts = blog_articles();
$siteUrl = 'https://primevisionsolutions.fr';
$curLang = pvs_current_lang();
$blogCanon = pvs_canonical_for_lang($siteUrl.'/blog', $curLang);
$items = []; $n = 0;
foreach ($posts as $p) { $items[] = ['@type'=>'ListItem','position'=>++$n,'url'=>pvs_canonical_for_lang($siteUrl.'/blog/'.$p['slug'], $curLang),'name'=>$p['h1']]; }
$extraSchema = ['@type'=>'Blog','@id'=>$blogCanon.'#blog','name'=>t('blg.seo.title'),'url'=>$blogCanon,'inLanguage'=>pvs_bcp47_lang($curLang),'publisher'=>['@id'=>$siteUrl.'/#organization'],'blogPost'=>array_map(fn($p) => ['@type'=>'BlogPosting','headline'=>$p['h1'],'url'=>pvs_canonical_for_lang($siteUrl.'/blog/'.$p['slug'], $curLang),'datePublished'=>$p['date']], array_values($posts))];

// Catégories : libellé, nombre d'articles, icône (déduite du service de l'article).
$ico = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'mobile'=>'smartphone', 'ai'=>'spark', 'data'=>'database', 'ux'=>'user', 'maint'=>'shield'];
$cats = [];
foreach ($posts as $p) { $s = blog_slug((string)$p['cat']); $cats[$s] = [(string)$p['cat'], ($cats[$s][1] ?? 0) + 1, $cats[$s][2] ?? ($ico[$p['service'] ?? ''] ?? 'spark')]; }

// Carte d'article : image en fond, texte en bas, numéro. Toute la carte est cliquable via le titre.
function blg_card(array $p, array $tarifs, array $slugs, int $i): string {
  $alt = trim((string)($p['imgAlt'] ?? '')) !== '' ? (string)$p['imgAlt'] : (string)$p['h1'];
  $img = photo($p['img'] ?? '', $alt, 'blg-img', $i > 0) ?: vis((string)($p['service'] ?? ''), 'blg-ph', $alt);
  $min = blog_minutes(blog_html($p, $tarifs, $slugs));
  $q = mb_strtolower(implode(' ', [$p['h1'], $p['desc'], $p['cat'], implode(' ', (array)($p['keywords'] ?? []))]));
  $u = '/blog/'.e($p['slug']);
  return '<li class="blg-item" data-r style="--i:'.($i % 3).'" data-cat="'.e(blog_slug((string)$p['cat'])).'" data-ts="'.(int)strtotime((string)$p['date']).'" data-title="'.e(mb_strtolower($p['h1'])).'" data-q="'.e($q).'">'
    .'<article class="blg-card"><div class="blg-cover">'.$img.'</div><span class="blg-no" aria-hidden="true"></span>'
    .'<div class="blg-tags"><span class="blg-chip">'.e($p['cat']).'</span><span class="blg-flag">'.e(t('blg.featured')).'</span></div>'
    .'<div class="blg-body"><p class="blg-meta"><time datetime="'.e($p['date']).'">'.e(blog_date($p['date'])).'</time><span>'.$min.' '.e(t('blg.read_min')).'</span></p>'
    .'<h2><a href="'.$u.'">'.e($p['h1']).'</a></h2><p class="blg-desc">'.e($p['desc']).'</p>'
    .'<span class="blg-more" aria-hidden="true">'.e(t('home.blog.read')).'<svg viewBox="0 0 24 24" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></div></article></li>';
}
$extraCss = $posts ? ['/assets/css/blog.css'] : [];
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center blg-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span><span class="orb o3" data-par="-.04"></span>
<div class="wrap" style="position:relative"><p class="blg-kicker" data-r><?= e(t('blg.kicker')) ?></p><h1 class="post-h1" data-r style="--i:1"><?= e(t('blg.h1')) ?></h1><p class="lead" data-r style="--i:2"><?= e(t('blg.lead')) ?></p></div></section>

<?php if ($posts): ?>
<section class="blg-sec"><div class="blg-bg" aria-hidden="true"><span class="blg-aura a1"></span><span class="blg-aura a2"></span></div>
<div class="wrap blg-layout">
  <aside class="blg-side" aria-label="<?= e(t('blg.search_ph')) ?>">
    <div class="blg-panel">
      <label class="blg-s"><span class="sr"><?= e(t('blg.search_ph')) ?></span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" id="blg-q" placeholder="<?= e(t('blg.search_ph')) ?>" autocomplete="off"></label>
      <p class="blg-h" id="blg-hc"><?= e(t('nav.services')) ?></p>
      <div class="blg-cats" role="group" aria-labelledby="blg-hc">
        <button type="button" class="blg-cat" data-cat="all" aria-pressed="true"><span class="blg-ic"><?= icon('layers') ?></span><span class="blg-lab"><?= e(t('blg.all')) ?></span><span class="blg-n"><?= count($posts) ?></span></button>
        <?php foreach ($cats as $s => [$label, $c, $ic]): ?><button type="button" class="blg-cat" data-cat="<?= e($s) ?>" aria-pressed="false"><span class="blg-ic"><?= icon($ic) ?></span><span class="blg-lab"><?= e($label) ?></span><span class="blg-n"><?= $c ?></span></button><?php endforeach; ?>
      </div>
      <label class="blg-h" for="blg-sort" style="display:block"><?= e(t('blg.sort_h')) ?></label>
      <select id="blg-sort"><option value="new"><?= e(t('blg.sort.new')) ?></option><option value="old"><?= e(t('blg.sort.old')) ?></option><option value="az"><?= e(t('blg.sort.az')) ?></option></select>
      <button type="button" class="btn alt blg-reset" data-blg-reset hidden><?= e(t('blg.reset')) ?></button>
    </div>
    <div class="blg-cta"><h2><?= e(t('blg.side_h2')) ?></h2><p><?= e(t('blg.side_p')) ?></p><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a></div>
  </aside>

  <div class="blg-main">
    <p class="blg-count" role="status" aria-live="polite"><b id="blg-num"><?= count($posts) ?></b> <span id="blg-word" data-singular="<?= e(t('blg.word_1')) ?>" data-plural="<?= e(t('blg.word_n')) ?>"><?= e(count($posts) > 1 ? t('blg.word_n') : t('blg.word_1')) ?></span></p>
    <ul class="blg-grid"><?php $i = 0; foreach ($posts as $p) echo blg_card($p, $tarifs, $slugs, $i++); ?></ul>
    <div class="blg-empty" hidden><h2><?= e(t('blg.empty_h2')) ?></h2><p><?= e(t('blg.empty_p')) ?></p><button type="button" class="btn" data-blg-reset><?= e(t('blg.empty_btn')) ?></button></div>
    <div class="blg-loadwrap"><button type="button" class="btn alt" id="blg-more" hidden><?= e(t('blg.more_btn')) ?></button></div>
  </div>
</div></section>
<script src="/assets/js/blog.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/blog.js') ?>" defer></script>
<?php else: ?>
<section class="band"><div class="wrap center"><p class="lead"><?= e(t('blg.soon')) ?></p></div></section>
<?php endif; ?>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r><?= e(t('blg.cta_h2')) ?></h2><p class="lead" data-r style="--i:1"><?= e(t('blg.cta_lead')) ?></p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>