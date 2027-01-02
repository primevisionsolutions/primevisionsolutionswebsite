<?php
/**
 * Section « On commence petit, et utile » : photo d'équipe et démarche en quatre étapes.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-app';
$sectionTitle = html_entity_decode($v->txt($contentPage . '.approche.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="app-approach">
  <div class="site-wrap app-approach-grid">
    <div class="app-approach-img">
      <?= $v->site_image($contentPage . '.approche.photo') ?>
    </div>
    <div>
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2',
          'text' => $sectionTitle,
      ]) ?>
      <ol>
        <?php for ($i = 1; $i <= 4; $i++): ?>
        <li class="app-delay--<?= $v->attr((string) ($i - 1)) ?>" data-v="m">
          <b class="service-drop" aria-hidden="true"></b>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.approche.etape_' . $i . '_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.approche.etape_' . $i . '_texte') ?></p>
          </div>
        </li>
        <?php endfor; ?>
      </ol>
    </div>
  </div>
</section>
