<?php
/**
 * Section 3 : groupe « Être visible, et choisi » (Site web, Boutique en ligne, Design UI et UX).
 */
$cards = is_array($serviceCards ?? null) ? $serviceCards : [];
$web = is_array($cards['web'] ?? null) ? $cards['web'] : [];
$shop = is_array($cards['shop'] ?? null) ? $cards['shop'] : [];
$ux = is_array($cards['ux'] ?? null) ? $cards['ux'] : [];
$titleText = html_entity_decode($v->txt('services.groupe_visible.titre'), ENT_QUOTES, 'UTF-8');
$moreLabel = html_entity_decode($v->txt('services.groupe_visible.cta_plus'), ENT_QUOTES, 'UTF-8');
$uxScreens = [
    ['cls' => 'services-design-screen--1', 'label' => 'services.groupe_visible.ux_scene_etape_1'],
    ['cls' => 'services-design-screen--2', 'label' => 'services.groupe_visible.ux_scene_etape_2'],
    ['cls' => 'services-design-screen--3', 'label' => 'services.groupe_visible.ux_scene_etape_3'],
];
?>
<section class="services-group">
  <div class="site-wrap">
    <div class="services-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 services-title-720',
          'text' => $titleText,
      ]) ?>
      <p class="services-muted"><?= $v->txt('services.groupe_visible.introduction') ?></p>
    </div>
    <ul class="services-cards">
      <li id="web" class="services-card--7" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <div class="services-browser services-browser--web">
            <div class="services-browser-bar"><i></i><i></i><i></i><span><?= $v->txt('services.groupe_visible.web_scene_url') ?></span></div>
            <div class="services-web-view">
              <p class="services-web-nav"><b><b class="services-drop"></b><?= $v->txt('services.groupe_visible.web_scene_marque') ?></b><span><?= $v->txt('services.groupe_visible.web_scene_nav_1') ?></span><span><?= $v->txt('services.groupe_visible.web_scene_nav_2') ?></span><span><?= $v->txt('services.groupe_visible.web_scene_nav_3') ?></span></p>
              <div class="services-web-hero"><h6><?= $v->txt('services.groupe_visible.web_scene_titre') ?></h6><p><?= $v->txt('services.groupe_visible.web_scene_texte') ?></p><em><?= $v->txt('services.groupe_visible.web_scene_cta') ?></em></div>
              <p class="services-web-tags"><span><?= $v->txt('services.groupe_visible.web_scene_tag_1') ?></span><span><?= $v->txt('services.groupe_visible.web_scene_tag_2') ?></span><span><?= $v->txt('services.groupe_visible.web_scene_tag_3') ?></span></p>
            </div>
          </div>
          <div class="services-toast services-toast--web"><b class="services-drop"></b><span><?= $v->txt('services.groupe_visible.web_scene_notif_titre') ?><small><?= $v->txt('services.groupe_visible.web_scene_notif_texte') ?></small></span></div>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($web['link']['url'] ?? '/creation-site-web')) ?>"><?= $v->typo((string) ($web['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_visible.web_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.web_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.web_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.web_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($web['link']['url'] ?? '/creation-site-web'), 'label' => $moreLabel, 'variant' => 'plain', 'arrow' => true, 'extraClass' => 'services-btn-light']) ?>
            <a class="site-link" href="<?= $v->attr((string) ($web['devis']['url'] ?? '/contact?service=web')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($web['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($web['tarifs']['url'] ?? '/tarifs#web')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($web['tarifs']['label'] ?? '')) ?></span></a>
          </p>
        </div>
      </li>
      <li id="shop" class="services-card--5" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <div class="services-cart">
            <p class="services-cart-head"><b><?= $v->txt('services.groupe_visible.shop_scene_titre') ?></b><span><?= $v->txt('services.groupe_visible.shop_scene_nb') ?></span></p>
            <p><span><?= $v->txt('services.groupe_visible.shop_scene_l1_nom') ?></span><b><?= $v->txt('services.groupe_visible.shop_scene_l1_prix') ?></b></p>
            <p><span><?= $v->txt('services.groupe_visible.shop_scene_l2_nom') ?></span><b><?= $v->txt('services.groupe_visible.shop_scene_l2_prix') ?></b></p>
            <p><span><?= $v->txt('services.groupe_visible.shop_scene_l3_nom') ?></span><b><?= $v->txt('services.groupe_visible.shop_scene_l3_prix') ?></b></p>
            <p class="services-cart-total"><span><?= $v->txt('services.groupe_visible.shop_scene_total') ?></span><b><?= $v->txt('services.groupe_visible.shop_scene_total_prix') ?></b></p>
            <p class="services-cart-cta"><span><?= $v->txt('services.groupe_visible.shop_scene_cta_avant') ?></span><span><?= $v->txt('services.groupe_visible.shop_scene_cta_apres') ?></span></p>
          </div>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($shop['link']['url'] ?? '/creation-boutique-en-ligne')) ?>"><?= $v->typo((string) ($shop['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_visible.shop_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.shop_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.shop_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.shop_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($shop['link']['url'] ?? '/creation-boutique-en-ligne'), 'label' => $moreLabel, 'variant' => 'plain', 'arrow' => true, 'extraClass' => 'services-btn-light']) ?>
            <a class="site-link" href="<?= $v->attr((string) ($shop['devis']['url'] ?? '/contact?service=shop')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($shop['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($shop['tarifs']['url'] ?? '/tarifs#shop')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($shop['tarifs']['label'] ?? '')) ?></span></a>
          </p>
        </div>
      </li>
      <li id="ux" class="services-card--12" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <div class="services-design">
            <?php foreach ($uxScreens as $screen): ?>
            <div class="services-design-screen <?= $v->attr($screen['cls']) ?>">
              <div>
                <p class="services-design-brand"><b class="services-drop"></b><?= $v->txt('services.groupe_visible.ux_scene_marque') ?></p>
                <h6><?= $v->txt('services.groupe_visible.ux_scene_titre') ?></h6>
                <p class="services-design-tabs"><span><?= $v->txt('services.groupe_visible.ux_scene_onglet_1') ?></span><span><?= $v->txt('services.groupe_visible.ux_scene_onglet_2') ?></span><span><?= $v->txt('services.groupe_visible.ux_scene_onglet_3') ?></span></p>
                <p class="services-design-slot"><b><?= $v->txt('services.groupe_visible.ux_scene_c1_titre') ?></b><small><?= $v->txt('services.groupe_visible.ux_scene_c1_horaire') ?></small></p>
                <p class="services-design-slot"><b><?= $v->txt('services.groupe_visible.ux_scene_c2_titre') ?></b><small><?= $v->txt('services.groupe_visible.ux_scene_c2_horaire') ?></small></p>
                <p class="services-design-cta"><?= $v->txt('services.groupe_visible.ux_scene_cta') ?></p>
              </div>
              <b class="services-design-label"><?= $v->txt($screen['label']) ?></b>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($ux['link']['url'] ?? '/design-ui-ux')) ?>"><?= $v->typo((string) ($ux['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_visible.ux_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.ux_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.ux_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_visible.ux_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($ux['link']['url'] ?? '/design-ui-ux'), 'label' => $moreLabel, 'variant' => 'plain', 'arrow' => true, 'extraClass' => 'services-btn-light']) ?>
            <a class="site-link" href="<?= $v->attr((string) ($ux['devis']['url'] ?? '/contact?service=ux')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($ux['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($ux['tarifs']['url'] ?? '/tarifs#ux')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($ux['tarifs']['label'] ?? '')) ?></span></a>
            <?php if (is_array($ux['extra'] ?? null)): ?>
            <a class="site-link" href="<?= $v->attr((string) ($ux['extra']['url'] ?? '/configurateur-style')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($ux['extra']['label'] ?? '')) ?></span></a>
            <?php endif; ?>
          </p>
        </div>
      </li>
    </ul>
  </div>
</section>
