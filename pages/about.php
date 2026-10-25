<?php
$page  = 'about';
$title = t('about.seo.title');
$desc  = t('about.seo.desc');
$extraCss = ['/assets/css/about.css'];
include TEMPLATES_PATH.'/header.php';

$val = [
  ['message', t('about.val.1.t'), t('about.val.1.d')],
  ['layers',  t('about.val.2.t'), t('about.val.2.d')],
  ['tag',     t('about.val.3.t'), t('about.val.3.d')],
  ['shield',  t('about.val.4.t'), t('about.val.4.d')],
];
$svcIcons = ['web'=>'globe', 'shop'=>'cart', 'app'=>'bolt', 'mobile'=>'smartphone', 'ai'=>'spark', 'data'=>'database', 'ux'=>'user', 'maint'=>'shield'];
$steps = [
  [t('home.step.1.t'), t('home.step.1.d')],
  [t('home.step.2.t'), t('home.step.2.d')],
  [t('home.step.3.t'), t('home.step.3.d')],
  [t('home.step.4.t'), t('home.step.4.d')],
  [t('home.step.5.t'), t('home.step.5.d')],
];
$minWeb = (int)($tarifs['web'][1][0][1] ?? 0);
?>

<section class="band dark center ab-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <p class="ab-kicker" data-r><?= e(t('about.kicker')) ?></p>
  <h1 class="post-h1" data-r style="--i:1"><?= e(t('about.h1')) ?></h1>
  <p class="lead" data-r style="--i:2"><?= e(t('about.lead')) ?></p>
  <div class="actions" data-r style="--i:3"><a class="btn" href="/contact"><?= e(t('about.cta1')) ?></a><a class="btn alt" href="/services"><?= e(t('about.cta2')) ?></a></div>
  <ul class="ab-facts" data-r style="--i:4">
    <li><b><?= count($services) ?></b><span><?= e(t('about.fact1')) ?></span></li>
    <li><b>1</b><span><?= e(t('about.fact2')) ?></span></li>
    <li><b><?= $minWeb ? e(euro($minWeb)) : 'Prix' ?></b><span><?= e(t('about.fact3')) ?></span></li>
  </ul>
</div></section>

<section class="band"><div class="wrap ab-split">
  <div data-r>
    <p class="ab-eyebrow"><?= e(t('about.mis.eye')) ?></p>
    <h2><?= e(t('about.mis.h2')) ?></h2>
    <p><?= e(t('about.mis.p1')) ?></p>
    <p><?= e(t('about.mis.p2')) ?></p>
    <div class="actions"><a class="btn alt" href="/realisations"><?= e(t('home.rz.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div>
  </div>
  <div data-r style="--i:1"><?= photo('about', SITE, 'ab-photo') ?></div>
</div></section>

<section class="band ab-vals"><div class="wrap">
  <p class="ab-eyebrow" data-r><?= e(t('about.val.eye')) ?></p>
  <h2 data-r><?= e(t('about.val.h2')) ?></h2>
  <div class="ab-grid ab-g4"><?php foreach ($val as $i => [$ic, $vt, $vd]): ?>
    <article class="ab-card" data-r style="--i:<?= $i % 4 ?>"><span class="ab-ic"><?= icon($ic) ?></span><h3><?= e($vt) ?></h3><p><?= e($vd) ?></p></article>
  <?php endforeach; ?></div>
</div></section>

<section class="band dark ab-exps" id="expertises"><div class="wrap">
  <p class="ab-eyebrow" data-r><?= e(t('svc.kicker')) ?></p>
  <h2 data-r><?= e(t('home.exp.h2')) ?></h2>
  <p class="lead" data-r style="--i:1"><?= e(t('home.exp.lead')) ?></p>
  <div class="ab-grid ab-g2"><?php $i = 0; foreach ($services as $k => $sv): if (!isset($slugs[$k])) continue; $from = $tarifs[$k][1][0][1] ?? null; ?>
    <a class="ab-card ab-exp" href="/<?= e($slugs[$k]) ?>" data-r style="--i:<?= $i++ % 2 ?>">
      <span class="ab-ic"><?= icon($svcIcons[$k] ?? 'spark') ?></span>
      <h3><?= e($sv[0]) ?></h3><p><?= e($sv[1]) ?></p>
      <ul class="checks"><?php foreach (($sv[2] ?? []) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
      <span class="ab-foot"><?php if ($from): ?><span class="from"><?= e(t('home.exp.from')) ?> <?= e(euro((int)$from)) ?><?= e($tarifs[$k][0]) ?> HT</span><?php endif; ?><span class="ab-more"><?= e(t('ck.more')) ?><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></span>
    </a>
  <?php endforeach; ?></div>
</div></section>

<section class="band"><div class="wrap"><p class="scrub"><?= e(t('about.scrub')) ?></p></div></section>

<section class="band dark" style="padding-top:0"><div class="wrap">
  <p class="ab-eyebrow" data-r><?= e(t('home.show.cta2')) ?></p>
  <h2 data-r><?= e(t('home.steps.h2')) ?></h2>
  <ol class="steps"><?php foreach ($steps as $i => [$stT, $stD]): ?><li data-n="<?= $i + 1 ?>" data-r><h3><?= e($stT) ?></h3><p><?= e($stD) ?></p></li><?php endforeach; ?></ol>
</div></section>

<section class="band"><div class="wrap ab-split ab-split-r">
  <div data-r>
    <p class="ab-eyebrow"><?= e(t('about.kicker')) ?></p>
    <h2><?= e(t('svc.over.h2')) ?></h2>
    <ul class="checks">
      <li>Artisans, commerçants, cabinets d’architectes, agences de rénovation et professions libérales voulant renforcer leur visibilité et recevoir des demandes qualifiées</li>
      <li>PME, bureaux d’études et sociétés de services souhaitant remplacer leurs tableurs par une application web ou mobile (iOS &amp; Android) sur mesure</li>
      <li>Dirigeants et équipes opérationnelles désirant centraliser leurs données (BI, ETL, Data Science), automatiser leurs tâches et répondre plus vite grâce à un assistant IA cadré</li>
    </ul>
  </div>
  <aside class="ab-promise" data-r style="--i:1" aria-label="<?= e(t('about.prom.h3')) ?>">
    <h3><?= e(t('about.prom.h3')) ?></h3>
    <ul class="checks">
      <li><?= e(t('about.prom.1')) ?></li>
      <li><?= e(t('about.prom.2')) ?></li>
      <li><?= e(t('about.prom.3')) ?></li>
      <li><?= e(t('about.prom.4')) ?></li>
    </ul>
    <a class="btn" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a>
  </aside>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap ab-legal" data-r>
  <h2><?= e(t('ft.legal')) ?></h2>
  <p><strong>PRIME VISION SOLUTIONS</strong> — <?= e(ADDR_STREET.', '.ADDR_CITY) ?>, SIRET 130 493 273 00010 (TVA FR53130493273). <a href="/mentions-legales"><?= e(t('ft.legal')) ?></a>.</p>
</div></section>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r><?= e(t('about.cta.h2')) ?></h2><p class="lead" data-r style="--i:1"><?= e(t('about.cta.lead')) ?></p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
