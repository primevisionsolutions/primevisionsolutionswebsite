<?php
/**
 * Section refonte : comparateur avant / après utilisable à la souris, au tactile et au clavier.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-web';
$ctaAudit = is_array($ctaAudit ?? null) ? $ctaAudit : ['label' => '', 'url' => '/audit-gratuit'];
$r = $contentPage . '.refonte.';
$line1Words = $v->site_words(html_entity_decode($v->txt($r . 'titre_ligne_1'), ENT_QUOTES, 'UTF-8'));
$line2Words = $v->site_words(html_entity_decode($v->txt($r . 'titre_ligne_2'), ENT_QUOTES, 'UTF-8'));
$line1Count = count($line1Words);
$line2Last = count($line2Words) - 1;
$ariaLabel = html_entity_decode($v->txt($r . 'curseur_aria'), ENT_QUOTES, 'UTF-8');
?>
<section class="web-redesign">
  <div class="site-wrap web-redesign-grid">
    <div class="web-compare" data-module="before-after" data-initial="52">
      <div class="web-compare-before" aria-hidden="true">
        <div class="web-old-site">
          <div class="web-old-header"><?= $v->txt($r . 'ancien_entete') ?></div>
          <div class="web-old-nav">
            <span><?= $v->txt($r . 'ancien_nav_1') ?></span>
            <span><?= $v->txt($r . 'ancien_nav_2') ?></span>
            <span><?= $v->txt($r . 'ancien_nav_3') ?></span>
            <span><?= $v->txt($r . 'ancien_nav_4') ?></span>
            <span><?= $v->txt($r . 'ancien_nav_5') ?></span>
          </div>
          <div class="web-old-body">
            <div class="web-old-sidebar">
              <b><?= $v->txt($r . 'ancien_menu_titre') ?></b>
              <u><?= $v->txt($r . 'ancien_lien_1') ?></u>
              <u><?= $v->txt($r . 'ancien_lien_2') ?></u>
              <u><?= $v->txt($r . 'ancien_lien_3') ?></u>
              <u><?= $v->txt($r . 'ancien_lien_4') ?></u>
              <u><?= $v->txt($r . 'ancien_lien_5') ?></u>
              <b><?= $v->txt($r . 'ancien_actus_titre') ?></b>
              <p><?= $v->txt($r . 'ancien_actus_texte') ?></p>
            </div>
            <div class="web-old-content">
              <h6><?= $v->txt($r . 'ancien_titre') ?></h6>
              <?= $v->site_image($r . 'ancien_image') ?>
              <p><?= $v->txt($r . 'ancien_texte_1') ?></p>
              <p><?= $v->txt($r . 'ancien_texte_2') ?> <u><?= $v->txt($r . 'ancien_cliquez') ?></u></p>
            </div>
          </div>
          <div class="web-old-foot"><?= $v->txt($r . 'ancien_pied') ?></div>
        </div>
      </div>
      <div class="web-compare-after" aria-hidden="true">
        <?= $v->partial('site/pages/service/_web_linden_preview', ['contentPage' => $contentPage]) ?>
      </div>
      <span class="web-compare-label web-compare-label--left"><?= $v->txt($r . 'label_avant') ?></span>
      <span class="web-compare-label web-compare-label--right"><?= $v->txt($r . 'label_apres') ?></span>
      <div class="web-compare-handle" aria-hidden="true">
        <i><svg width="22" height="14" viewBox="0 0 22 14" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 1L1 7l6 6M15 1l6 6-6 6"/></svg></i>
      </div>
      <input type="range" min="0" max="100" value="52" data-ba-input aria-label="<?= $v->attr($ariaLabel) ?>">
    </div>
    <div>
      <h2 class="site-title site-h2" data-v="t">
        <?php foreach ($line1Words as $index => $word): ?>
        <span class="site-word site-word--<?= $v->attr((string) min($index, 24)) ?>"><i><?= $v->e($word) ?></i></span><?php if ($index < $line1Count - 1): ?> <?php endif; ?>
        <?php endforeach; ?><br>
        <?php foreach ($line2Words as $index => $word): ?>
          <?php $wordClass = 'site-word site-word--' . min($line1Count + $index, 24); ?>
          <?php if ($index === $line2Last): ?>
        <span class="site-nowrap"><span class="<?= $v->attr($wordClass) ?>"><i><?= $v->e($word) ?></i></span><b class="site-dot" aria-hidden="true"></b></span>
          <?php else: ?>
        <span class="<?= $v->attr($wordClass) ?>"><i><?= $v->e($word) ?></i></span> 
          <?php endif; ?>
        <?php endforeach; ?>
      </h2>
      <p class="service-muted"><?= $v->txt($r . 'introduction') ?></p>
      <ul class="web-redesign-list">
        <li><b class="service-drop" aria-hidden="true"></b><?= $v->txt($r . 'point_1') ?></li>
        <li><b class="service-drop" aria-hidden="true"></b><?= $v->txt($r . 'point_2') ?></li>
        <li><b class="service-drop" aria-hidden="true"></b><?= $v->txt($r . 'point_3') ?></li>
      </ul>
      <?php if (($ctaAudit['url'] ?? '') !== '' && ($ctaAudit['label'] ?? '') !== ''): ?>
      <?= $v->partial('site/components/button', [
          'href' => (string) $ctaAudit['url'],
          'label' => (string) $ctaAudit['label'],
          'variant' => 'amber',
          'arrow' => true,
      ]) ?>
      <?php endif; ?>
    </div>
  </div>
</section>
