<?php
/**
 * Section 1 : ouverture avec cinq lames photo et leurs vignettes animées.
 */
$homeLinks = is_array($homeLinks ?? null) ? $homeLinks : [];
$bladeLinks = is_array($bladeLinks ?? null) ? $bladeLinks : [];
$heroLead = is_string($heroLead ?? null) ? $heroLead : html_entity_decode($v->txt('accueil.ouverture.sous_titre'), ENT_QUOTES, 'UTF-8');
$devis = is_array($homeLinks['cta_devis'] ?? null) ? $homeLinks['cta_devis'] : ['label' => '', 'url' => '/contact'];
$realisations = is_array($homeLinks['cta_realisations'] ?? null) ? $homeLinks['cta_realisations'] : ['label' => '', 'url' => '/realisations'];
$discoverPrefix = html_entity_decode($v->txt('accueil.ouverture.decouvrir_prefixe'), ENT_QUOTES, 'UTF-8');
$eyebrow = trim(html_entity_decode($v->txt('accueil.ouverture.surtitre'), ENT_QUOTES, 'UTF-8'));
$blades = [
    ['key' => 1, 'img' => 'accueil.ouverture.lame_1_image', 'eager' => true],
    ['key' => 2, 'img' => 'accueil.ouverture.lame_2_image', 'eager' => false],
    ['key' => 3, 'img' => 'accueil.ouverture.lame_3_image', 'eager' => false],
    ['key' => 4, 'img' => 'accueil.ouverture.lame_4_image', 'eager' => false],
    ['key' => 5, 'img' => 'accueil.ouverture.lame_5_image', 'eager' => false],
];
?>
<section class="home-hero">
  <svg class="site-watermark home-wm-hero" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
  <?= $v->partial('site/components/motion_toggle') ?>
  <div class="home-hero-copy">
    <h1 class="site-title home-hero-title"><?php if ($eyebrow !== ''): ?><span class="home-hero-eyebrow"><?= $v->txt('accueil.ouverture.surtitre') ?></span> <?php endif; ?><?= $v->txt('accueil.ouverture.titre_ligne_1') ?> <span><?= $v->txt('accueil.ouverture.titre_ligne_2') ?><b class="site-dot" aria-hidden="true"></b></span></h1>
    <p class="home-hero-lead"><?= $v->e($heroLead) ?></p>
    <div class="home-hero-actions">
      <?= $v->partial('site/components/button', [
          'href' => (string) ($devis['url'] ?? '/contact'),
          'label' => (string) ($devis['label'] ?? ''),
          'variant' => 'amber',
          'arrow' => true,
      ]) ?>
      <a class="home-btn-outline" href="<?= $v->attr((string) ($realisations['url'] ?? '/realisations')) ?>"><?= $v->typo((string) ($realisations['label'] ?? '')) ?></a>
    </div>
  </div>
  <div class="site-blades" role="group" aria-label="<?= $v->txt('accueil.ouverture.lames_aria') ?>" data-module="home-blades">
    <?php foreach ($blades as $index => $blade): ?>
      <?php
      $k = $blade['key'];
      $isActive = $index === 0;
      $bladeLink = is_array($bladeLinks[$k] ?? null) ? $bladeLinks[$k] : ['label' => '', 'url' => '/'];
      $titleRaw = (string) ($bladeLink['label'] ?? '');
      $textRaw = html_entity_decode($v->txt('accueil.ouverture.lame_' . $k . '_texte'), ENT_QUOTES, 'UTF-8');
      $url = (string) ($bladeLink['url'] ?? '/');
      ?>
    <div class="home-blade home-blade--<?= $v->attr((string) $index) ?><?php if ($isActive): ?> is-active<?php endif; ?>" data-blade="<?= $v->attr((string) $index) ?>">
      <?= $v->site_image($blade['img'], ['eager' => $blade['eager'], 'sizes' => '(max-width: 900px) 100vw, 46vw']) ?>
      <span class="home-blade-bar" aria-hidden="true"></span>
      <span class="site-blade-label" aria-hidden="true"><?= $v->e($titleRaw) ?></span>
      <span class="site-blade-caption" aria-hidden="true"><?= $v->e($titleRaw) ?><small><?= $v->e($textRaw) ?></small></span>
      <button type="button" data-blade-trigger="<?= $v->attr((string) $index) ?>" aria-pressed="<?= $v->attr($isActive ? 'true' : 'false') ?>" aria-label="<?= $v->attr($titleRaw . '. ' . $textRaw) ?>"></button>
      <a class="home-blade-link" href="<?= $v->attr($url) ?>" aria-label="<?= $v->attr($discoverPrefix . "\u{00A0}: " . $titleRaw) ?>"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></a>
    </div>
    <?php endforeach; ?>
    <div class="home-mock home-mock--site" aria-hidden="true">
      <div class="home-m15-pc">
        <div class="home-m15-shell">
          <div class="home-m15-screen">
            <div class="home-m15-url"><i></i><i></i><i></i><span><?= $v->txt('accueil.vignettes.site_url') ?></span></div>
            <div class="home-m15-viewport">
              <div class="home-m15-editor">
                <div class="home-m15-top"><b><?= $v->txt('accueil.vignettes.site_marque') ?></b><span><?= $v->txt('accueil.vignettes.site_nav_1') ?></span><span><?= $v->txt('accueil.vignettes.site_nav_2') ?></span><span><?= $v->txt('accueil.vignettes.site_nav_3') ?></span></div>
                <div class="home-m15-hero">
                  <div><h6><?= $v->txt('accueil.vignettes.site_titre') ?></h6><p><?= $v->txt('accueil.vignettes.site_texte') ?></p><span class="home-m15-btn"><?= $v->txt('accueil.vignettes.site_bouton') ?></span></div>
                  <?= $v->site_image('accueil.vignettes.site_img_1', ['eager' => true, 'priority' => false, 'sizes' => '220px']) ?>
                </div>
                <p class="home-m15-row-title"><?= $v->txt('accueil.vignettes.site_section') ?></p>
                <div class="home-m15-grid"><?= $v->site_image('accueil.vignettes.site_img_2', ['sizes' => '120px']) ?><?= $v->site_image('accueil.vignettes.site_img_3', ['sizes' => '120px']) ?><?= $v->site_image('accueil.vignettes.site_img_1', ['sizes' => '120px']) ?></div>
              </div>
            </div>
          </div>
        </div>
        <div class="home-m15-base"></div>
      </div>
      <div class="home-m15-pop"><b class="home-mock-drop"></b><span><?= $v->txt('accueil.vignettes.site_statut') ?></span></div>
    </div>
    <div class="home-mock home-mock--shop" aria-hidden="true">
      <div class="home-mock-win">
        <div class="home-mock-head"><b><?= $v->txt('accueil.vignettes.boutique_marque') ?></b><span class="home-mock-cart"><svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h12l-1 9.5H4L3 6zM6 6a3 3 0 0 1 6 0"/></svg><i><u><?= $v->txt('accueil.vignettes.boutique_panier_0') ?></u><u><?= $v->txt('accueil.vignettes.boutique_panier_1') ?></u></i></span></div>
        <?= $v->site_image('accueil.vignettes.boutique_img_1', ['sizes' => '240px']) ?>
        <div class="site-meta-row"><span><?= $v->txt('accueil.vignettes.boutique_produit') ?></span><b><?= $v->txt('accueil.vignettes.boutique_prix') ?></b></div>
        <div class="home-mock-btn"><span><?= $v->txt('accueil.vignettes.boutique_btn_avant') ?></span><span><?= $v->txt('accueil.vignettes.boutique_btn_apres') ?></span></div>
        <div class="home-mock-grid"><?= $v->site_image('accueil.vignettes.boutique_img_2', ['sizes' => '120px']) ?><?= $v->site_image('accueil.vignettes.boutique_img_3', ['sizes' => '120px']) ?></div>
      </div>
    </div>
    <div class="home-mock home-mock--app" aria-hidden="true">
      <div class="home-mock-win">
        <div class="home-m15-rail"><b class="home-mock-drop"></b><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 7l6-5 6 5v7H2z"/></svg><span><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 3h10v11H3zM6 6h4M6 9h4"/></svg></span><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 13V8M8 13V3M13 13V6"/></svg></div>
        <div class="home-mock-main">
          <div class="home-mock-line"><b><?= $v->txt('accueil.vignettes.appli_titre') ?></b><small><?= $v->txt('accueil.vignettes.appli_stock') ?> <i><u><?= $v->txt('accueil.vignettes.appli_stock_avant') ?></u><u><?= $v->txt('accueil.vignettes.appli_stock_apres') ?></u></i></small></div>
          <div class="home-mock-row home-mock-row--first"><span><?= $v->txt('accueil.vignettes.appli_cmd_1') ?></span><em><u><?= $v->txt('accueil.vignettes.appli_cmd_1_avant') ?></u><u><?= $v->txt('accueil.vignettes.appli_cmd_1_apres') ?></u></em></div>
          <div class="home-mock-row"><span><?= $v->txt('accueil.vignettes.appli_cmd_2') ?></span><em><?= $v->txt('accueil.vignettes.appli_cmd_2_statut') ?></em></div>
          <div class="home-mock-row"><span><?= $v->txt('accueil.vignettes.appli_cmd_3') ?></span><em><?= $v->txt('accueil.vignettes.appli_cmd_3_statut') ?></em></div>
          <div class="home-mock-action"><span><?= $v->txt('accueil.vignettes.appli_btn_avant') ?></span><span><?= $v->txt('accueil.vignettes.appli_btn_apres') ?></span></div>
        </div>
      </div>
      <svg class="home-mock-cursor" viewBox="0 0 20 20"><path d="M3 2l13 7-6 1.6L7 17z" fill="#061230" stroke="#fff" stroke-width="1.5" stroke-linejoin="round"/></svg>
    </div>
    <div class="home-mock home-mock--ai" aria-hidden="true">
      <div class="home-ai-win">
        <div class="home-ai-head"><b class="home-mock-drop"></b><span><?= $v->txt('accueil.vignettes.ia_titre') ?><small><?= $v->txt('accueil.vignettes.ia_sous_titre') ?></small></span></div>
        <div class="home-ai-chat">
          <p class="home-ai-q"><?= $v->txt('accueil.vignettes.ia_q1') ?></p>
          <p class="home-ai-a home-ai-a--1"><u><?= $v->txt('accueil.vignettes.ia_r1') ?></u><s><i></i><i></i><i></i></s></p>
          <p class="home-ai-q home-ai-q--2"><?= $v->txt('accueil.vignettes.ia_q2') ?></p>
          <p class="home-ai-a home-ai-a--2"><?= $v->txt('accueil.vignettes.ia_r2') ?></p>
        </div>
      </div>
    </div>
    <div class="home-mock home-mock--ui" aria-hidden="true">
      <div class="home-ui-win">
        <div class="home-ui-head"><b class="home-mock-drop"></b><span><?= $v->txt('accueil.vignettes.ui_titre') ?></span><em><?= $v->txt('accueil.vignettes.ui_typo') ?></em></div>
        <div class="home-ui-body">
          <div class="home-ui-card">
            <?= $v->site_image('accueil.vignettes.ui_img', ['sizes' => '220px']) ?>
            <div class="home-ui-copy"><b><?= $v->txt('accueil.vignettes.ui_plat') ?></b><p><?= $v->txt('accueil.vignettes.ui_plat_desc') ?></p><span class="home-ui-btn"><?= $v->txt('accueil.vignettes.ui_bouton') ?></span></div>
          </div>
          <div class="home-ui-palette"><span><?= $v->txt('accueil.vignettes.ui_couleur') ?></span><u class="home-ui-swatch home-ui-swatch--1"></u><u class="home-ui-swatch home-ui-swatch--2"></u><u class="home-ui-swatch home-ui-swatch--3"></u></div>
        </div>
      </div>
      <svg class="home-ui-cursor" viewBox="0 0 20 20"><path d="M3 2l13 7-6 1.6L7 17z" fill="#061230" stroke="#fff" stroke-width="1.5" stroke-linejoin="round"/></svg>
      <div class="home-ui-badge"><b class="home-mock-drop"></b><span><?= $v->txt('accueil.vignettes.ui_valide') ?></span></div>
    </div>
  </div>
</section>
