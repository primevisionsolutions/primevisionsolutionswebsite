<?php
/**
 * Section « Prête à vendre dès le premier jour » : six garanties préparées avant l'ouverture.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-shop';
$sectionTitle = html_entity_decode($v->txt($contentPage . '.prete.titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="shop-ready">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $sectionTitle,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.prete.introduction') ?></p>
    </div>
    <ul>
      <?php for ($i = 1; $i <= 6; $i++): ?>
      <li class="shop-delay--<?= $v->attr((string) (($i - 1) % 3)) ?>" data-v="m">
        <b class="service-drop" aria-hidden="true"></b>
        <h3 class="site-title"><?= $v->txt($contentPage . '.prete.point_' . $i . '_titre') ?></h3>
        <p><?= $v->txt($contentPage . '.prete.point_' . $i . '_texte') ?></p>
      </li>
      <?php endfor; ?>
    </ul>
  </div>
</section>
