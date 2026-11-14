<?php
if (!defined('SCHEMA_WITH_ADDRESS')) define('SCHEMA_WITH_ADDRESS', true);
$page = 'about';
$title = t('about.seo.title');
$desc  = t('about.seo.desc');
$extraCss = ['/assets/css/about.css'];
$extraJs  = ['/assets/js/about.js'];
include TEMPLATES_PATH.'/header.php';

$vals = [
  ['user',    t('about.val.1.t'), t('about.val.1.d')],
  ['layers',  t('about.val.2.t'), t('about.val.2.d')],
  ['message', t('about.val.3.t'), t('about.val.3.d')],
  ['shield',  t('about.val.4.t'), t('about.val.4.d')],
];

$svcIcons = [
  'web'    => 'globe',
  'shop'   => 'cart',
  'app'    => 'layers',
  'mobile' => 'smartphone',
  'ai'     => 'spark',
  'data'   => 'chart',
  'ux'     => 'bolt',
  'maint'  => 'shield',
];

$promises = [
  t('about.prom.1'),
  t('about.prom.2'),
  t('about.prom.3'),
  t('about.prom.4'),
];
?>
<section class="band hero dark center ab-hero">
  <span class="ab-mesh" aria-hidden="true"></span>
  <span class="orb o1" data-par="-.08" aria-hidden="true"></span>
  <span class="orb o2" data-par=".06" aria-hidden="true"></span>
  <span class="orb o3" data-par="-.04" aria-hidden="true"></span>
  <div class="wrap">
    <p class="ab-kicker" data-r><span class="ab-dot" aria-hidden="true"></span><?= e(t('about.kicker')) ?></p>
    <h1 data-r style="--i:1"><?= e(t('about.h1_1')) ?> <span class="ab-grad"><?= e(t('about.h1_2')) ?></span></h1>
    <p class="lead" data-r style="--i:2"><?= e(t('about.lead')) ?></p>
    <div class="actions" data-r style="--i:3">
      <a class="btn" href="/contact"><?= e(t('about.cta1')) ?></a>
      <a class="btn alt" href="#expertises"><?= e(t('about.cta2')) ?></a>
    </div>
    <dl class="ab-facts" data-r style="--i:4">
      <div class="ab-fact">
        <dt class="sr"><?= e(t('about.fact1')) ?></dt>
        <dd><strong data-count="<?= count($services) ?>"><?= count($services) ?></strong><span><?= e(t('about.fact1')) ?></span></dd>
      </div>
      <div class="ab-fact">
        <dt class="sr"><?= e(t('about.fact2')) ?></dt>
        <dd><strong data-count="1">1</strong><span><?= e(t('about.fact2')) ?></span></dd>
      </div>
      <div class="ab-fact">
        <dt class="sr"><?= e(t('about.fact3')) ?></dt>
        <dd><strong data-count="100" data-suffix=" %">100 %</strong><span><?= e(t('about.fact3')) ?></span></dd>
      </div>
    </dl>
  </div>
</section>

<section class="band ab-story" aria-labelledby="ab-mission-h">
  <div class="wrap ab-story-grid">
    <div class="ab-story-copy" data-r>
      <p class="ab-eyebrow"><?= e(t('about.mis.eye')) ?></p>
      <h2 id="ab-mission-h"><?= e(t('about.mis.h2')) ?></h2>
      <p><?= e(t('about.mis.p1')) ?></p>
      <p><?= e(t('about.mis.p2')) ?></p>
    </div>
    <div class="ab-visual-wrap" data-r style="--i:1">
      <div class="ab-visual-card" data-par="-.03">
        <span class="ab-vis-glow" aria-hidden="true"></span>
        <div class="ab-vis-badge ab-vis-badge--top">
          <?= icon('globe') ?><span><?= e(t('about.vis.bdg1')) ?></span>
        </div>
        <div class="ab-photo-frame">
          <?= photo('about', SITE, 'ab-photo') ?>
        </div>
        <div class="ab-vis-badge ab-vis-badge--bot">
          <?= icon('shield') ?><span><?= e(t('about.vis.bdg2')) ?></span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="band dark ab-exps-band" id="expertises" aria-labelledby="ab-exp-h">
  <span class="ab-exp-aura" aria-hidden="true"></span>
  <div class="wrap">
    <div class="ab-exp-head">
      <div class="ab-exp-title" data-r>
        <p class="ab-eyebrow"><?= e(t('about.exp.eye')) ?></p>
        <h2 id="ab-exp-h"><?= e(t('about.exp.h2')) ?></h2>
      </div>
      <div class="ab-exp-intro" data-r style="--i:1">
        <p class="ab-exp-lead"><?= e(t('about.exp.lead')) ?></p>
        <p class="ab-exp-seo"><?= e(t('about.exp.seo')) ?></p>
      </div>
    </div>

    <div class="ab-exp-grid">
      <?php $idx = 0; foreach ($services as $k => $sv): if (!isset($slugs[$k])) continue; $num = str_pad((string)(++$idx), 2, '0', STR_PAD_LEFT); ?>
      <article class="ab-exp-card" data-glow data-r style="--i:<?= ($idx - 1) % 2 ?>">
        <div class="ab-exp-top">
          <span class="ab-exp-ic" aria-hidden="true"><?= icon($svcIcons[$k] ?? 'spark') ?></span>
          <span class="ab-exp-num" aria-hidden="true"><?= e($num) ?></span>
        </div>
        <h3><a class="ab-exp-title-link" href="/<?= e($slugs[$k]) ?>"><?= e($sv[0]) ?></a></h3>
        <p class="ab-exp-desc"><?= e(t('about.exp.'.$k, $sv[1])) ?></p>
        <div class="ab-exp-foot">
          <a class="ab-exp-btn" href="/<?= e($slugs[$k]) ?>">
            <span><?= e(t('about.exp.btn')) ?></span>
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="band ab-vals-band" aria-labelledby="ab-vals-h">
  <div class="wrap">
    <p class="scrub ab-scrub"><?= e(t('about.scrub')) ?></p>

    <div class="ab-vals-head" data-r>
      <p class="ab-eyebrow"><?= e(t('about.val.eye')) ?></p>
      <h2 id="ab-vals-h"><?= e(t('about.val.h2')) ?></h2>
    </div>

    <div class="ab-val-grid">
      <?php foreach ($vals as $i => [$ic, $vt, $vd]): ?>
      <article class="ab-val-card" data-glow data-r style="--i:<?= $i % 4 ?>">
        <div class="ab-val-top">
          <span class="ab-val-ic" aria-hidden="true"><?= icon($ic) ?></span>
          <span class="ab-val-idx" aria-hidden="true">0<?= $i + 1 ?></span>
        </div>
        <h3><?= e($vt) ?></h3>
        <p><?= e($vd) ?></p>
      </article>
      <?php endforeach; ?>
    </div>

    <div class="ab-guarantees" data-r>
      <div class="ab-guar-head">
        <span class="ab-guar-ic" aria-hidden="true"><?= icon('check') ?></span>
        <h3><?= e(t('about.prom.h3')) ?></h3>
      </div>
      <ul class="ab-guar-list">
        <?php foreach ($promises as $pr): ?>
        <li><?= icon('check') ?><span><?= e($pr) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<?php
$aboutLg      = pvs_current_lang();
$teamMembers  = pvs_authors_published($aboutLg);
if ($teamMembers):
  $teamEye = match ($aboutLg) { 'en' => 'People & expertise', 'it' => 'Persone e competenze', default => 'Savoir-faire humain' };
  $teamH2  = match ($aboutLg) { 'en' => 'The team', 'it' => 'Il team', default => 'L’équipe' };
  $teamSub = match ($aboutLg) {
    'en' => 'Direct contact with the specialists who design, build and maintain your digital tools.',
    'it' => 'Contatto diretto con gli specialisti che progettano, sviluppano e mantengono i tuoi strumenti digitali.',
    default => 'Des interlocuteurs identifiés qui conçoivent, développent et maintiennent directement vos outils numériques.',
  };
  $teamCta = match ($aboutLg) { 'en' => 'View profile & articles', 'it' => 'Vedi profilo e articoli', default => 'Voir le profil et les articles' };
?>
<section class="band pvs-rel-alt" id="equipe" aria-labelledby="ab-team-h">
  <div class="wrap">
    <div class="ab-vals-head" data-r>
      <p class="ab-eyebrow"><?= e($teamEye) ?></p>
      <h2 id="ab-team-h"><?= e($teamH2) ?></h2>
      <p class="lead" style="margin:.45rem 0 0"><?= e($teamSub) ?></p>
    </div>
    <div class="pvs-rel-grid" style="margin-top:1.75rem">
      <?php foreach (array_values($teamMembers) as $tIdx => $tm):
        $tmPhoto = pvs_author_photo_url((string)($tm['photo'] ?? ''));
      ?>
      <article class="pvs-rel-card" data-r style="--i:<?= $tIdx % 3 ?>">
        <div style="display:flex;align-items:center;gap:.85rem">
          <?php if ($tmPhoto !== ''): ?>
            <img class="pvs-author-av" src="<?= e($tmPhoto) ?>" alt="<?= e($tm['name']) ?>" width="56" height="56" style="width:56px;height:56px" loading="lazy">
          <?php else: ?>
            <span class="pvs-author-av" style="width:56px;height:56px;font-size:1.05rem" aria-hidden="true"><?= e(pvs_author_initials($tm['name'])) ?></span>
          <?php endif; ?>
          <div style="min-width:0">
            <h3 style="margin:0"><a href="/equipe/<?= e($tm['slug']) ?>"><?= e($tm['name']) ?></a></h3>
            <?php if ($tm['role'] !== ''): ?><p style="margin:.15rem 0 0;font-size:.86rem;font-weight:600;color:var(--acc,#0b5cff)"><?= e($tm['role']) ?></p><?php endif; ?>
          </div>
        </div>
        <?php if ($tm['bio'] !== ''): ?><p><?= e($tm['bio']) ?></p><?php endif; ?>
        <?php if (!empty($tm['expertise'])): ?>
          <ul class="pvs-exp-tags"><?php foreach (array_slice($tm['expertise'], 0, 4) as $exp): ?><li><?= e($exp) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <a class="pvs-rel-cta" href="/equipe/<?= e($tm['slug']) ?>"><?= e($teamCta) ?> <span aria-hidden="true">→</span></a>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="band dark center cta-band">
  <?= parallax_img('cta', '', -0.18) ?>
  <div class="wrap" data-r>
    <h2><?= e(t('about.cta.h2')) ?></h2>
    <p class="lead"><?= e(t('about.cta.lead')) ?></p>
    <div class="actions">
      <a class="btn" href="/contact"><?= e(t('about.cta1')) ?></a>
      <a class="btn alt" href="/realisations"><?= e(t('nav.portfolio', 'Réalisations')) ?></a>
    </div>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
