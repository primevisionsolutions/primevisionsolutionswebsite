<?php
$page = 'index';
$title = t('home.seo.title');
$desc  = t('home.seo.desc');
$preloadWebp = '/assets/img/photos/site-scroll.webp';
$siteUrl = 'https://primevisionsolutions.fr';
if (!empty($faq)) {
  $extraSchema = [
    '@type'      => 'FAQPage',
    '@id'        => $siteUrl.'/#faq',
    'mainEntity' => array_map(
      static fn(array $qa): array => [
        '@type'          => 'Question',
        'name'           => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
      ],
      $faq
    ),
  ];
}
include TEMPLATES_PATH.'/header.php';
$dk = ['web', 'mobile', 'ai', 'maint'];
$why = [
  ['user',    t('home.why.1.t'), t('home.why.1.d')],
  ['tag',     t('home.why.2.t'), t('home.why.2.d')],
  ['layers',  t('home.why.3.t'), t('home.why.3.d')],
  ['shield',  t('home.why.4.t'), t('home.why.4.d')],
  ['bolt',    t('home.why.5.t'), t('home.why.5.d')],
  ['message', t('home.why.6.t'), t('home.why.6.d')],
];
?>
<section class="band hero dark center">
  <span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span><span class="orb o3" data-par="-.04"></span>
  <div class="wrap">
    <h1 data-r><?= e(t('home.hero.h1')) ?></h1>
    <p class="lead" data-r style="--i:1"><?= e(t('home.hero.lead')) ?></p>
    <div class="actions" data-r style="--i:2"><a class="btn" href="/contact"><?= e(t('home.hero.cta1')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div>
    <div class="stage" data-par="-.05">
      <svg class="links" viewBox="0 0 1000 620" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <g fill="none" stroke="rgba(255,255,255,.28)" stroke-width="1.5" stroke-dasharray="4 8"><path id="lk1" d="M420 300Q200 170 70 110"/><path id="lk2" d="M420 300Q700 130 870 40"/><path id="lk3" d="M420 300Q230 470 120 530"/><path id="lk4" d="M420 300Q760 330 960 300"/></g>
        <g fill="#00B8FF"><circle r="5"><animateMotion dur="4.5s" repeatCount="indefinite"><mpath href="#lk1"/></animateMotion></circle><circle r="5"><animateMotion dur="5.5s" begin="-1.5s" repeatCount="indefinite"><mpath href="#lk2"/></animateMotion></circle><circle r="5"><animateMotion dur="5s" begin="-3s" repeatCount="indefinite"><mpath href="#lk3"/></animateMotion></circle><circle r="5"><animateMotion dur="6s" begin="-2s" repeatCount="indefinite"><mpath href="#lk4"/></animateMotion></circle></g>
      </svg>
      <span class="chip c1" data-par="-.12"><?= icon('globe') ?><?= e(t('home.chip.1')) ?></span><span class="chip c2" data-par=".08"><?= icon('spark') ?><?= e(t('home.chip.2')) ?></span><span class="chip c3" data-par="-.2"><?= icon('cart') ?><?= e(t('home.chip.3')) ?></span><span class="chip c4" data-par=".14"><?= icon('shield') ?><?= e(t('home.chip.4')) ?></span>
      <div class="lap" data-r style="--i:3"><div class="lap-lid"><div class="lap-scr"><picture class="pic-c"><source srcset="/assets/img/photos/site-scroll.webp" type="image/webp"><img src="/assets/img/photos/site-scroll.jpg" alt="<?= e(match (pvs_current_lang()) { 'en' => 'Preview of a web platform designed by Prime Vision Solutions', 'it' => 'Anteprima di una piattaforma web progettata da Prime Vision Solutions', default => 'Aperçu d’une interface conçue par notre agence web Paris Prime Vision Solutions' }) ?>" width="1440" height="2600" fetchpriority="high" decoding="async"></picture></div></div><div class="lap-base"></div></div>
      <div class="ph-wrap" data-r style="--i:5"><?php include TEMPLATES_PATH.'/chat.php'; ?></div>
    </div>
  </div>
</section>

<section class="band"><div class="wrap"><p class="scrub"><?= e(t('home.scrub')) ?></p></div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r><?= e(t('home.exp.h2')) ?></h2>
  <p class="lead" data-r style="--i:1"><?= e(t('home.exp.lead')) ?></p>
  <div class="tiles"><?php $i = 0; foreach ($services as $k => $s): $o = $tarifs[$k][1]; ?>
    <a class="tile t-<?= e($k) ?><?= in_array($k, $dk, true) ? ' dark' : '' ?>" href="/<?= e($slugs[$k]) ?>" data-r style="--i:<?= $i++ % 2 ?>"><h3><?= e($s[0]) ?></h3><p><?= e($s[1]) ?></p><span class="from"><?= e(t('home.exp.from')) ?> <?= euro((int)$o[0][1]) ?><?= e($tarifs[$k][0]) ?> <?= e(t('ct.s1.ht', 'HT')) ?></span><?= vis($k, 'tile-art', $s[0]) ?></a>
  <?php endforeach; ?></div>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r><?= e(t('home.why.h2')) ?></h2>
  <div class="feats"><?php foreach ($why as $i => [$ic, $t, $d]): ?><div class="feat" data-r style="--i:<?= $i % 3 ?>"><div class="ic"><?= icon($ic) ?></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div><?php endforeach; ?></div>
</div></section>

<section class="band dark"><div class="wrap split-ai">
  <div data-r><h2><?= e(t('home.ai.h2')) ?></h2><p class="lead"><?= e(t('home.ai.lead')) ?></p>
  <ul class="checks"><li><?= e(t('home.ai.c1')) ?></li><li><?= e(t('home.ai.c2')) ?></li><li><?= e(t('home.ai.c3')) ?></li></ul>
  <div class="actions"><a class="btn" href="/chatbot-ia-et-automatisation"><?= e(t('home.ai.cta1')) ?></a><a class="btn alt" href="/tarifs#ai"><?= e(t('home.ai.cta2')) ?></a></div></div>
  <div class="ph-wrap2" data-r style="--i:1"><?php include TEMPLATES_PATH.'/chat.php'; ?></div>
</div></section>

<section class="band hm-demos" aria-labelledby="hm-demos-h">
  <div class="wrap">
    <div class="hm-demos-head center">
      <p class="hm-demos-kicker" data-r><?= e(t('home.demos.kick')) ?></p>
      <h2 id="hm-demos-h" data-r style="--i:1"><?= e(t('home.demos.h2')) ?></h2>
      <p class="lead" data-r style="--i:2"><?= e(t('home.demos.lead')) ?></p>
    </div>

    <div class="hm-demos-grid">
      <a class="hm-demo-card hm-demo-ia" href="/demo-ia" data-r>
        <div class="hm-demo-vis" aria-hidden="true">
          <div class="hm-mini-phone">
            <span class="hm-mp-isl"></span>
            <div class="hm-mp-hd"><i></i><span><?= e(t('home.demo1.ph_hd', 'Assistant Métier 24h/24')) ?></span></div>
            <div class="hm-mp-b bot"><?= e(t('home.demo1.ph_b1', 'Quel type de projet souhaitez-vous chiffrer ?')) ?></div>
            <div class="hm-mp-b usr"><?= e(t('home.demo1.ph_u1', 'Rénovation 75 m² — 75015')) ?></div>
            <div class="hm-mp-b bot ok"><?= e(t('home.demo1.ph_b2', '✓ Secteur couvert · Fiche transmise')) ?></div>
          </div>
          <div class="hm-demo-tags">
            <span><?= e(t('home.demo1.t1', 'Artisan / BTP')) ?></span>
            <span><?= e(t('home.demo1.t2', 'Architecte & Conseil')) ?></span>
            <span><?= e(t('home.demo1.t3', 'E-commerce')) ?></span>
            <span><?= e(t('home.demo1.t4', 'Services B2B')) ?></span>
          </div>
        </div>
        <div class="hm-demo-body">
          <span class="hm-demo-badge"><?= icon('spark') ?> <?= e(t('home.demo1.bdg')) ?></span>
          <h3><?= e(t('home.demo1.h3')) ?></h3>
          <p><?= e(t('home.demo1.p')) ?></p>
          <span class="hm-demo-go"><?= e(t('home.demo1.go')) ?> <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
        </div>
      </a>

      <a class="hm-demo-card hm-demo-style" href="/configurateur-style" data-r style="--i:1">
        <div class="hm-demo-vis" aria-hidden="true">
          <div class="hm-mini-browser">
            <div class="hm-mb-top"><i></i><i></i><i></i><span><?= e(t('home.demo2.domain', 'votre-entreprise.fr')) ?></span></div>
            <div class="hm-mb-body">
              <div class="hm-mb-swatches">
                <b style="background:#0B5CFF"></b>
                <b style="background:#059669"></b>
                <b style="background:#C2410C"></b>
                <b style="background:#6D28D9"></b>
                <em>Aa</em>
              </div>
              <div class="hm-mb-hero">
                <div class="hm-mb-lines"><span></span><span class="s"></span><i></i></div>
                <div class="hm-mb-pic"></div>
              </div>
            </div>
          </div>
          <div class="hm-demo-tags">
            <span><?= e(t('home.demo2.t1', '4 ambiances')) ?></span>
            <span><?= e(t('home.demo2.t2', '8 palettes')) ?></span>
            <span><?= e(t('home.demo2.t3', 'Modules à la carte')) ?></span>
            <span><?= e(t('home.demo2.t4', 'Mode aléatoire 🎲')) ?></span>
          </div>
        </div>
        <div class="hm-demo-body">
          <span class="hm-demo-badge"><?= icon('layers') ?> <?= e(t('home.demo2.bdg')) ?></span>
          <h3><?= e(t('home.demo2.h3')) ?></h3>
          <p><?= e(t('home.demo2.p')) ?></p>
          <span class="hm-demo-go"><?= e(t('home.demo2.go')) ?> <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
        </div>
      </a>

      <a class="hm-demo-card hm-demo-mobile" href="/simulateur-mobile" data-r style="--i:2">
        <div class="hm-demo-vis" aria-hidden="true">
          <div class="hm-mini-app">
            <div class="hm-ma-dev ios">
              <span class="hm-ma-top"></span>
              <span class="hm-ma-os">iOS · App Store</span>
              <div class="hm-ma-card"></div>
              <div class="hm-ma-row"><i></i><i></i></div>
              <div class="hm-ma-nav"><b></b><b></b><b></b></div>
            </div>
            <div class="hm-ma-dev and">
              <span class="hm-ma-top"></span>
              <span class="hm-ma-os">Android · Play</span>
              <div class="hm-ma-card"></div>
              <div class="hm-ma-row"><i></i><i></i></div>
              <div class="hm-ma-nav"><b></b><b></b><b></b></div>
            </div>
          </div>
          <div class="hm-demo-tags">
            <span><?= e(t('home.demo3.t1', 'iOS & Android')) ?></span>
            <span><?= e(t('home.demo3.t2', 'Cross-plateforme')) ?></span>
            <span><?= e(t('home.demo3.t3', 'Push & Offline')) ?></span>
            <span><?= e(t('home.demo3.t4', 'Budget HT en direct')) ?></span>
          </div>
        </div>
        <div class="hm-demo-body">
          <span class="hm-demo-badge"><?= icon('smartphone') ?> <?= e(t('home.demo3.bdg', 'Simulateur mobile')) ?></span>
          <h3><?= e(t('home.demo3.h3', 'Simulateur d’Application Mobile')) ?></h3>
          <p><?= e(t('home.demo3.p', 'Choisissez vos plateformes (iOS, Android, Flutter/React Native), vos écrans et vos fonctionnalités pour visualiser votre application sur smartphone et son budget marché en direct.')) ?></p>
          <span class="hm-demo-go"><?= e(t('home.demo3.go', 'Simuler mon app mobile')) ?> <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
        </div>
      </a>
    </div>
  </div>
</section>

<section class="band show dark"><?= parallax_img('parallax-1', '-.06') ?>
  <div class="wrap"><h2 data-r><?= e(t('home.show.h2_1')) ?><br><?= e(t('home.show.h2_2')) ?></h2>
  <ul class="checks" data-r style="--i:1"><li><?= e(t('home.show.c1')) ?></li><li><?= e(t('home.show.c2')) ?></li><li><?= e(t('home.show.c3')) ?></li></ul>
  <div class="actions" data-r style="--i:2"><a class="btn" href="/services"><?= e(t('home.show.cta1')) ?></a><a class="btn alt" href="/about"><?= e(t('home.show.cta2')) ?></a></div></div></section>

<?php $news = array_slice(blog_articles(), 0, 6); if ($news): ?>
<section class="band" aria-labelledby="news-h"><div class="wrap" data-news>
  <div class="news-head"><h2 id="news-h" data-r><?= e(t('home.blog.h2')) ?></h2>
    <div class="news-nav"><button type="button" class="news-btn" data-dir="-1" aria-label="<?= e(t('home.blog.prev', 'Articles précédents')) ?>">←</button><button type="button" class="news-btn" data-dir="1" aria-label="<?= e(t('home.blog.next', 'Articles suivants')) ?>">→</button></div></div>
  <div class="news-track" tabindex="0" role="region" aria-label="<?= e(t('home.blog.h2')) ?>">
  <?php foreach ($news as $na): ?>
    <article class="post-card">
      <a class="post-card-img" href="/blog/<?= e($na['slug']) ?>" tabindex="-1" aria-hidden="true"><?= photo($na['img'] ?? '', trim((string)($na['imgAlt'] ?? '')) !== '' ? (string)$na['imgAlt'] : (string)$na['h1'], '') ?></a>
      <div class="post-card-b">
        <p class="post-meta"><span class="post-cat"><?= e($na['cat']) ?></span><time datetime="<?= e($na['date']) ?>"><?= e(blog_date($na['date'])) ?></time></p>
        <h3><a href="/blog/<?= e($na['slug']) ?>"><?= e($na['h1']) ?></a></h3>
        <p><?= e($na['desc']) ?></p>
        <a class="btn" href="/blog/<?= e($na['slug']) ?>"><?= e(t('home.blog.read')) ?><span class="sr"> : <?= e($na['short'] ?? $na['h1']) ?></span></a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <div class="actions center" style="margin-top:1.5rem"><a class="btn alt" href="/blog"><?= e(t('home.blog.all')) ?></a></div>
</div></section>
<?php endif; ?>

<?php
$trustHome = pvs_trust_settings();
if (!empty($trustHome['show_reassurance'])):
  $reassureLang = $curLang ?? pvs_current_lang();
  $reassureTxt  = pvs_reassurance_text($reassureLang);
  $reassureAria = match ($reassureLang) {
    'en'    => 'Verified company registration and mastered technologies',
    'it'    => 'Informazioni aziendali verificabili e tecnologie padroneggiate',
    default => 'Informations vérifiables sur l’entreprise et technologies maîtrisées',
  };
  $reassureParts = array_values(array_filter(array_map('trim', preg_split('/\s+—\s+/u', $reassureTxt) ?: [])));
?>
<section class="band reassure-band" aria-label="<?= e($reassureAria) ?>">
  <div class="wrap">
    <div class="reassure-bar" data-r>
      <?php if (count($reassureParts) >= 2): ?>
      <ul class="reassure-list">
        <?php foreach ($reassureParts as $rpIdx => $rpItem): ?>
        <li class="reassure-item">
          <span class="reassure-ic" aria-hidden="true">
            <?php if ($rpIdx === 0): ?>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
            <?php elseif ($rpIdx === 1): ?>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 2l7 3.2v6c0 5-3.4 9.3-7 10.8-3.6-1.5-7-5.8-7-10.8v-6L12 2z"/><path d="M9 12.2l2 2 4.2-4.4"/></svg>
            <?php else: ?>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 21s7-6.1 7-11.5A7 7 0 005 9.5C5 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            <?php endif; ?>
          </span>
          <span class="reassure-txt"><?= e($rpItem) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p class="reassure-single"><?= e($reassureTxt) ?></p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $cl = cms_clients(); if (!empty($cl['enabled']) && $cl['items']): $rep = max(1, (int)ceil(8 / count($cl['items']))); ?>
<section class="band logos" aria-labelledby="logos-h"><div class="wrap"><h2 id="logos-h" class="center logos-h" data-r><?= e($cl['title']) ?></h2></div>
<div class="logos-view" style="--dur:<?= count($cl['items']) * $rep * 5 ?>s"><ul class="logos-track">
<?php for ($g = 0; $g < 2; $g++): for ($r = 0; $r < $rep; $r++): foreach ($cl['items'] as $c):
  $dup = $g || $r;
  $cRel = '/assets/img/clients/'.(string)$c['logo'];
  $cWebp = preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $cRel);
  $cWh = img_dims($cRel);
  $cImg = '<img src="'.e($cRel).'" alt="'.($dup ? '' : e($c['name'])).'"'.$cWh.' loading="lazy" decoding="async">';
  if ($cWebp && $cWebp !== $cRel && is_file(PUBLIC_PATH.$cWebp)) {
    $cImg = '<picture class="pic-c"><source srcset="'.e($cWebp).'" type="image/webp">'.$cImg.'</picture>';
  }
?>
  <li<?= $dup ? ' aria-hidden="true"' : '' ?>><?php if (!empty($c['url'])): ?><a class="logo-item" href="<?= e($c['url']) ?>" target="_blank" rel="noopener noreferrer"<?= $dup ? ' tabindex="-1"' : ' aria-label="'.e($c['name']).'"' ?>><?= $cImg ?></a><?php else: ?><span class="logo-item"><?= $cImg ?></span><?php endif; ?></li>
<?php endforeach; endfor; endfor; ?>
</ul></div></section>
<?php endif; ?>

<?php $rz = array_values(array_slice(real_public(), 0, 3)); if ($rz): $rzn = count($rz); ?>
<section class="band dark rz-home" aria-labelledby="rz-h">
  <span class="orb o1" data-par="-.06"></span><span class="orb o2" data-par=".05"></span><span class="orb o3" data-par="-.03"></span>
  <div class="wrap">
    <div class="rz-head">
      <div><p class="rz-kicker" data-r><?= e(t('home.rz.kicker')) ?></p><h2 id="rz-h" data-r style="--i:1"><?= e(t('home.rz.h2_1')) ?> <span class="rz-grad"><?= e(t('home.rz.h2_2')) ?></span></h2><p class="lead" data-r style="--i:2"><?= e(t('home.rz.lead')) ?></p></div>
      <a class="btn" href="/realisations" data-r style="--i:3"><?= e(t('home.rz.cta')) ?></a>
    </div>
    <div class="rz-show rz-n<?= $rzn ?>"><?php foreach ($rz as $i => $r) echo real_card($r, $services, $i); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="band dark"><div class="wrap">
  <h2 data-r><?= e(t('home.steps.h2')) ?></h2>
  <ol class="steps">
    <li data-n="1" data-r><h3><?= e(t('home.step.1.t')) ?></h3><p><?= e(t('home.step.1.d')) ?></p></li>
    <li data-n="2" data-r><h3><?= e(t('home.step.2.t')) ?></h3><p><?= e(t('home.step.2.d')) ?></p></li>
    <li data-n="3" data-r><h3><?= e(t('home.step.3.t')) ?></h3><p><?= e(t('home.step.3.d')) ?></p></li>
    <li data-n="4" data-r><h3><?= e(t('home.step.4.t')) ?></h3><p><?= e(t('home.step.4.d')) ?></p></li>
    <li data-n="5" data-r><h3><?= e(t('home.step.5.t')) ?></h3><p><?= e(t('home.step.5.d')) ?></p></li>
  </ol>
</div></section>

<section class="band"><div class="wrap"><h2 class="center" data-r><?= e(t('home.faq.h2')) ?></h2>
  <div class="faq" data-r><?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r><?= e(t('home.cta.h2')) ?></h2><p class="lead" data-r style="--i:1"><?= e(t('home.cta.lead')) ?></p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact"><?= e(t('home.cta.btn1')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.cta.btn2')) ?></a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
