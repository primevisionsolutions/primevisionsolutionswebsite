<?php
/**
 * Section « Dessiné avec vous, pas pour vous » : photo, carte dossier remis et démarche en 4 étapes.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ux';
$sectionTitle = html_entity_decode($v->txt($contentPage . '.demarche.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="ux-approach">
  <div class="site-wrap ux-approach-grid">
    <div class="ux-approach-visual">
      <div class="ux-approach-photo">
        <?= $v->site_image($contentPage . '.demarche.photo') ?>
      </div>
      <div class="ux-deliverables" aria-hidden="true">
        <p class="ux-card-head"><b><?= $v->txt($contentPage . '.demarche.dossier_titre') ?></b><span><?= $v->txt($contentPage . '.demarche.dossier_client') ?></span></p>
        <ol>
          <?php for ($l = 1; $l <= 3; $l++): ?>
          <li class="ux-delay--<?= $v->attr((string) ($l - 1)) ?>"><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i><b><?= $v->txt($contentPage . '.demarche.liv_' . $l . '_nom') ?></b><span><?= $v->txt($contentPage . '.demarche.liv_' . $l . '_detail') ?></span></li>
          <?php endfor; ?>
        </ol>
      </div>
    </div>
    <div>
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2',
          'text' => $sectionTitle,
      ]) ?>
      <ol>
        <?php for ($i = 1; $i <= 4; $i++): ?>
        <li class="ux-delay--<?= $v->attr((string) ($i - 1)) ?>" data-v="m">
          <b class="service-drop" aria-hidden="true"></b>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.demarche.etape_' . $i . '_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.demarche.etape_' . $i . '_texte') ?></p>
          </div>
        </li>
        <?php endfor; ?>
      </ol>
    </div>
  </div>
</section>
