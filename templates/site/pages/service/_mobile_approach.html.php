<?php
/**
 * Section « De l'idée au bouton Obtenir » : démarche en 4 étapes, photo et carte de mise en ligne sur les stores.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-mobile';
$sectionTitle = html_entity_decode($v->txt($contentPage . '.demarche.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="mobile-approach">
  <div class="site-wrap mobile-approach-grid">
    <div>
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2',
          'text' => $sectionTitle,
      ]) ?>
      <ol>
        <?php for ($i = 1; $i <= 4; $i++): ?>
        <li class="mobile-delay--<?= $v->attr((string) ($i - 1)) ?>" data-v="m">
          <b class="service-drop" aria-hidden="true"></b>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.demarche.etape_' . $i . '_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.demarche.etape_' . $i . '_texte') ?></p>
          </div>
        </li>
        <?php endfor; ?>
      </ol>
    </div>
    <div class="mobile-approach-visual">
      <div class="mobile-approach-photo">
        <?= $v->site_image($contentPage . '.demarche.photo') ?>
      </div>
      <div class="mobile-store-card" aria-hidden="true">
        <div class="mobile-store-head"><b class="mobile-app-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14c0-5 4-8 8-8s8 3 8 8c0 2-1.500 3-3 3H7c-1.500 0-3-1-3-3zM9 7l2 4M13.500 6.500l2 4"/></svg></b><p><b><?= $v->txt($contentPage . '.demarche.store_nom') ?></b><span><?= $v->txt($contentPage . '.demarche.store_slogan') ?></span></p><em><?= $v->txt($contentPage . '.demarche.store_btn') ?></em></div>
        <ol>
          <?php for ($j = 1; $j <= 3; $j++): ?>
          <li class="mobile-delay--<?= $v->attr((string) ($j - 1)) ?>"><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i><?= $v->txt($contentPage . '.demarche.jalon_' . $j) ?></li>
          <?php endfor; ?>
        </ol>
      </div>
    </div>
  </div>
</section>
