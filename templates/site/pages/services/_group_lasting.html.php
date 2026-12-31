<?php
/**
 * Section 5 : groupe « Garder le cap, longtemps » (Analyse de données, Maintenance).
 */
$cards = is_array($serviceCards ?? null) ? $serviceCards : [];
$data = is_array($cards['data'] ?? null) ? $cards['data'] : [];
$maint = is_array($cards['maint'] ?? null) ? $cards['maint'] : [];
$titleText = html_entity_decode($v->txt('services.groupe_duree.titre'), ENT_QUOTES, 'UTF-8');
$moreLabel = html_entity_decode($v->txt('services.groupe_duree.cta_plus'), ENT_QUOTES, 'UTF-8');
?>
<section class="services-group">
  <div class="site-wrap">
    <div class="services-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 services-title-720',
          'text' => $titleText,
      ]) ?>
      <p class="services-muted"><?= $v->txt('services.groupe_duree.introduction') ?></p>
    </div>
    <ul class="services-cards">
      <li id="data" class="services-card--7" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <div class="services-data">
            <p class="services-data-sources"><span><?= $v->txt('services.groupe_duree.data_scene_s1') ?></span><span><?= $v->txt('services.groupe_duree.data_scene_s2') ?></span><span><?= $v->txt('services.groupe_duree.data_scene_s3') ?></span><span><?= $v->txt('services.groupe_duree.data_scene_s4') ?></span></p>
            <div class="services-data-board">
              <p class="services-cart-head"><b><?= $v->txt('services.groupe_duree.data_scene_titre') ?></b><span><?= $v->txt('services.groupe_duree.data_scene_maj') ?></span></p>
              <p><span><?= $v->txt('services.groupe_duree.data_scene_l1_k') ?></span><b><?= $v->txt('services.groupe_duree.data_scene_l1_v') ?></b></p>
              <p><span><?= $v->txt('services.groupe_duree.data_scene_l2_k') ?></span><b><?= $v->txt('services.groupe_duree.data_scene_l2_v') ?></b></p>
              <p><span><?= $v->txt('services.groupe_duree.data_scene_l3_k') ?></span><b><?= $v->txt('services.groupe_duree.data_scene_l3_v') ?></b></p>
              <p class="services-data-alert"><b class="services-drop"></b><span><?= $v->txt('services.groupe_duree.data_scene_alerte') ?></span></p>
            </div>
          </div>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($data['link']['url'] ?? '/analyse-ingenierie-donnees-data-science')) ?>"><?= $v->typo((string) ($data['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_duree.data_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_duree.data_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_duree.data_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_duree.data_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($data['link']['url'] ?? '/analyse-ingenierie-donnees-data-science'), 'label' => $moreLabel, 'variant' => 'plain', 'arrow' => true, 'extraClass' => 'services-btn-light']) ?>
            <a class="site-link" href="<?= $v->attr((string) ($data['devis']['url'] ?? '/contact?service=data')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($data['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($data['tarifs']['url'] ?? '/tarifs#data')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($data['tarifs']['label'] ?? '')) ?></span></a>
          </p>
        </div>
      </li>
      <li id="maint" class="services-card--5" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <ul class="services-log">
            <?php for ($i = 1; $i <= 4; $i++): ?>
            <li><small><?= $v->txt('services.groupe_duree.maint_scene_' . $i . '_h') ?></small><span><?= $v->txt('services.groupe_duree.maint_scene_' . $i . '_t') ?></span><b><?= $v->txt('services.groupe_duree.maint_scene_' . $i . '_s') ?></b></li>
            <?php endfor; ?>
          </ul>
          <p class="services-log-ok"><b class="services-drop"></b><?= $v->txt('services.groupe_duree.maint_scene_ok') ?></p>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($maint['link']['url'] ?? '/maintenance-site-web')) ?>"><?= $v->typo((string) ($maint['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_duree.maint_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_duree.maint_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_duree.maint_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_duree.maint_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($maint['link']['url'] ?? '/maintenance-site-web'), 'label' => $moreLabel, 'variant' => 'plain', 'arrow' => true, 'extraClass' => 'services-btn-light']) ?>
            <a class="site-link" href="<?= $v->attr((string) ($maint['devis']['url'] ?? '/contact?service=maint')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($maint['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($maint['tarifs']['url'] ?? '/tarifs#maint')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($maint['tarifs']['label'] ?? '')) ?></span></a>
          </p>
        </div>
      </li>
    </ul>
  </div>
</section>
