<?php
/**
 * Section 4 : groupe sombre « Gagner des heures chaque semaine » (Application sur mesure, mobile, IA).
 */
$cards = is_array($serviceCards ?? null) ? $serviceCards : [];
$app = is_array($cards['app'] ?? null) ? $cards['app'] : [];
$mobile = is_array($cards['mobile'] ?? null) ? $cards['mobile'] : [];
$ai = is_array($cards['ai'] ?? null) ? $cards['ai'] : [];
$titleText = html_entity_decode($v->txt('services.groupe_efficacite.titre'), ENT_QUOTES, 'UTF-8');
$moreLabel = html_entity_decode($v->txt('services.groupe_efficacite.cta_plus'), ENT_QUOTES, 'UTF-8');
?>
<section class="services-night site-dark site-section--watermark services-group">
  <svg class="site-watermark services-wm-night" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
  <div class="site-wrap">
    <div class="services-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 services-title-720',
          'text' => $titleText,
      ]) ?>
      <p class="services-night-muted"><?= $v->txt('services.groupe_efficacite.introduction') ?></p>
    </div>
    <ul class="services-cards">
      <li id="app" class="services-card--12 is-dark" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <div class="services-kanban">
            <p class="services-kanban-head"><b><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.app_scene_titre') ?></b><span><?= $v->txt('services.groupe_efficacite.app_scene_sem') ?></span><span><?= $v->txt('services.groupe_efficacite.app_scene_equipe') ?></span><em><?= $v->txt('services.groupe_efficacite.app_scene_btn') ?></em></p>
            <div>
              <div>
                <p><?= $v->txt('services.groupe_efficacite.app_scene_col_1') ?><span><?= $v->txt('services.groupe_efficacite.app_scene_col_1_n') ?></span></p>
                <p class="services-kanban-card"><b><?= $v->txt('services.groupe_efficacite.app_scene_k1_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k1_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k1_s') ?></small></p>
                <p class="services-kanban-card"><b><?= $v->txt('services.groupe_efficacite.app_scene_k2_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k2_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k2_s') ?></small></p>
              </div>
              <div>
                <p><?= $v->txt('services.groupe_efficacite.app_scene_col_2') ?><span><?= $v->txt('services.groupe_efficacite.app_scene_col_2_n') ?></span></p>
                <p class="services-kanban-card"><b><?= $v->txt('services.groupe_efficacite.app_scene_k3_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k3_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k3_s') ?></small></p>
                <p class="services-kanban-card"><b><?= $v->txt('services.groupe_efficacite.app_scene_k4_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k4_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k4_s') ?></small></p>
                <p class="services-kanban-card services-kanban-card--moving"><b><?= $v->txt('services.groupe_efficacite.app_scene_k5_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k5_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k5_s') ?></small></p>
              </div>
              <div>
                <p><?= $v->txt('services.groupe_efficacite.app_scene_col_3') ?><span><?= $v->txt('services.groupe_efficacite.app_scene_col_3_n') ?></span></p>
                <p class="services-kanban-card"><b><?= $v->txt('services.groupe_efficacite.app_scene_k6_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k6_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k6_s') ?></small></p>
              </div>
              <div>
                <p><?= $v->txt('services.groupe_efficacite.app_scene_col_4') ?><span><?= $v->txt('services.groupe_efficacite.app_scene_col_4_n') ?></span></p>
                <p class="services-kanban-card"><b><?= $v->txt('services.groupe_efficacite.app_scene_k7_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k7_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k7_s') ?></small></p>
                <p class="services-kanban-card"><b><?= $v->txt('services.groupe_efficacite.app_scene_k8_t') ?></b><?= $v->txt('services.groupe_efficacite.app_scene_k8_c') ?><small><?= $v->txt('services.groupe_efficacite.app_scene_k8_s') ?></small></p>
              </div>
            </div>
          </div>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($app['link']['url'] ?? '/application-sur-mesure')) ?>"><?= $v->typo((string) ($app['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_efficacite.app_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.app_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.app_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.app_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($app['link']['url'] ?? '/application-sur-mesure'), 'label' => $moreLabel, 'variant' => 'amber', 'arrow' => true]) ?>
            <a class="site-link" href="<?= $v->attr((string) ($app['devis']['url'] ?? '/contact?service=app')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($app['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($app['tarifs']['url'] ?? '/tarifs#app')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($app['tarifs']['label'] ?? '')) ?></span></a>
          </p>
        </div>
      </li>
      <li id="mobile" class="services-card--5 is-dark" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <div class="services-phone">
            <div>
              <p class="services-phone-head"><b><?= $v->txt('services.groupe_efficacite.mobile_scene_titre') ?></b><small><?= $v->txt('services.groupe_efficacite.mobile_scene_date') ?></small></p>
              <p class="services-phone-sync"><span><?= $v->txt('services.groupe_efficacite.mobile_scene_sync_1') ?></span><span><?= $v->txt('services.groupe_efficacite.mobile_scene_sync_2') ?></span></p>
              <p class="services-phone-item"><b><?= $v->txt('services.groupe_efficacite.mobile_scene_i1_h') ?></b><span><?= $v->txt('services.groupe_efficacite.mobile_scene_i1_t') ?><small><?= $v->txt('services.groupe_efficacite.mobile_scene_i1_s') ?></small></span><b class="services-drop"></b></p>
              <p class="services-phone-item"><b><?= $v->txt('services.groupe_efficacite.mobile_scene_i2_h') ?></b><span><?= $v->txt('services.groupe_efficacite.mobile_scene_i2_t') ?><small><?= $v->txt('services.groupe_efficacite.mobile_scene_i2_s') ?></small></span><b class="services-drop"></b></p>
              <p class="services-phone-item"><b><?= $v->txt('services.groupe_efficacite.mobile_scene_i3_h') ?></b><span><?= $v->txt('services.groupe_efficacite.mobile_scene_i3_t') ?><small><?= $v->txt('services.groupe_efficacite.mobile_scene_i3_s') ?></small></span></p>
              <p class="services-phone-item"><b><?= $v->txt('services.groupe_efficacite.mobile_scene_i4_h') ?></b><span><?= $v->txt('services.groupe_efficacite.mobile_scene_i4_t') ?><small><?= $v->txt('services.groupe_efficacite.mobile_scene_i4_s') ?></small></span></p>
              <p class="services-phone-cta"><?= $v->txt('services.groupe_efficacite.mobile_scene_btn') ?></p>
            </div>
          </div>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($mobile['link']['url'] ?? '/developpement-application-mobile-ios-android')) ?>"><?= $v->typo((string) ($mobile['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_efficacite.mobile_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.mobile_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.mobile_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.mobile_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($mobile['link']['url'] ?? '/developpement-application-mobile-ios-android'), 'label' => $moreLabel, 'variant' => 'amber', 'arrow' => true]) ?>
            <a class="site-link" href="<?= $v->attr((string) ($mobile['devis']['url'] ?? '/contact?service=mobile')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($mobile['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($mobile['tarifs']['url'] ?? '/tarifs#mobile')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($mobile['tarifs']['label'] ?? '')) ?></span></a>
            <?php if (is_array($mobile['extra'] ?? null)): ?>
            <a class="site-link" href="<?= $v->attr((string) ($mobile['extra']['url'] ?? '/simulateur-mobile')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($mobile['extra']['label'] ?? '')) ?></span></a>
            <?php endif; ?>
          </p>
        </div>
      </li>
      <li id="ai" class="services-card--7 is-dark" data-v="m">
        <div class="services-scene" aria-hidden="true">
          <ol class="services-timeline">
            <?php for ($i = 1; $i <= 4; $i++): ?>
            <li><b><?= $v->txt('services.groupe_efficacite.ai_scene_' . $i . '_h') ?></b><span><?= $v->txt('services.groupe_efficacite.ai_scene_' . $i . '_t') ?></span></li>
            <?php endfor; ?>
          </ol>
        </div>
        <div class="services-card-body">
          <h3 class="site-title"><a href="<?= $v->attr((string) ($ai['link']['url'] ?? '/chatbot-ia-et-automatisation')) ?>"><?= $v->typo((string) ($ai['link']['label'] ?? '')) ?></a></h3>
          <p><?= $v->txt('services.groupe_efficacite.ai_texte') ?></p>
          <ul>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.ai_point_1') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.ai_point_2') ?></li>
            <li><b class="services-drop"></b><?= $v->txt('services.groupe_efficacite.ai_point_3') ?></li>
          </ul>
          <p class="services-card-links">
            <?= $v->partial('site/components/button', ['href' => (string) ($ai['link']['url'] ?? '/chatbot-ia-et-automatisation'), 'label' => $moreLabel, 'variant' => 'amber', 'arrow' => true]) ?>
            <a class="site-link" href="<?= $v->attr((string) ($ai['devis']['url'] ?? '/contact?service=ai')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($ai['devis']['label'] ?? '')) ?></span></a>
            <a class="site-link" href="<?= $v->attr((string) ($ai['tarifs']['url'] ?? '/tarifs#ai')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($ai['tarifs']['label'] ?? '')) ?></span></a>
            <?php if (is_array($ai['extra'] ?? null)): ?>
            <a class="site-link" href="<?= $v->attr((string) ($ai['extra']['url'] ?? '/demo-ia')) ?>"><span class="site-link-underline"><?= $v->typo((string) ($ai['extra']['label'] ?? '')) ?></span></a>
            <?php endif; ?>
          </p>
        </div>
      </li>
    </ul>
  </div>
</section>
