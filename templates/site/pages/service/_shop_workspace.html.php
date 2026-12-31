<?php
/**
 * Section espace de gestion à quatre onglets (Commandes, Stock, Promotions, Factures).
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-shop';
$sectionTitle = html_entity_decode($v->txt($contentPage . '.espace.titre'), ENT_QUOTES, 'UTF-8');
$orderBadges = [
    1 => 'shop-badge--amber',
    2 => 'shop-badge--amber',
    3 => 'shop-badge--soft',
    4 => 'shop-badge--soft',
    5 => 'shop-badge--dark',
];
$stockItems = [
    ['n' => 1, 'bar' => 'shop-stock-bar--1', 'low' => false],
    ['n' => 2, 'bar' => 'shop-stock-bar--2', 'low' => true],
    ['n' => 3, 'bar' => 'shop-stock-bar--3', 'low' => false],
    ['n' => 4, 'bar' => 'shop-stock-bar--4', 'low' => false],
    ['n' => 5, 'bar' => 'shop-stock-bar--5', 'low' => false],
];
?>
<section class="shop-workspace">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $sectionTitle,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.espace.introduction') ?></p>
    </div>
    <ul class="shop-tabs" data-module="shop-tabs">
      <li class="is-active" data-tab-item>
        <button type="button" data-tab-trigger="0" aria-expanded="true" aria-controls="shop-tab-panel-0">
          <span><?= $v->txt($contentPage . '.espace.onglet_1_libelle') ?></span>
          <b class="service-drop" aria-hidden="true"></b>
        </button>
        <div id="shop-tab-panel-0" class="shop-tab-panel" data-tab-panel>
          <svg class="site-watermark shop-wm-tab" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.espace.onglet_1_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.espace.onglet_1_texte') ?></p>
          </div>
          <div class="shop-screen" aria-hidden="true">
            <p class="shop-screen-head">
              <b><?= $v->txt($contentPage . '.espace.onglet_1_ecran_titre') ?></b>
              <span><?= $v->txt($contentPage . '.espace.onglet_1_ecran_meta') ?></span>
              <em><?= $v->txt($contentPage . '.espace.onglet_1_ecran_cta') ?></em>
            </p>
            <div class="shop-table shop-table--orders">
              <p class="shop-table-head">
                <?php for ($c = 1; $c <= 5; $c++): ?>
                <span><?= $v->txt($contentPage . '.espace.onglet_1_col_' . $c) ?></span>
                <?php endfor; ?>
              </p>
              <?php foreach ($orderBadges as $n => $badgeClass): ?>
              <p>
                <span><?= $v->txt($contentPage . '.espace.cmd_' . $n . '_num') ?></span>
                <span><?= $v->txt($contentPage . '.espace.cmd_' . $n . '_client') ?></span>
                <span><?= $v->txt($contentPage . '.espace.cmd_' . $n . '_montant') ?></span>
                <span><?= $v->txt($contentPage . '.espace.cmd_' . $n . '_livraison') ?></span>
                <span><u class="<?= $v->attr($badgeClass) ?>"><?= $v->txt($contentPage . '.espace.cmd_' . $n . '_etat') ?></u></span>
              </p>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </li>
      <li data-tab-item>
        <button type="button" data-tab-trigger="1" aria-expanded="false" aria-controls="shop-tab-panel-1">
          <span><?= $v->txt($contentPage . '.espace.onglet_2_libelle') ?></span>
          <b class="service-drop" aria-hidden="true"></b>
        </button>
        <div id="shop-tab-panel-1" class="shop-tab-panel" data-tab-panel>
          <svg class="site-watermark shop-wm-tab" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.espace.onglet_2_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.espace.onglet_2_texte') ?></p>
          </div>
          <div class="shop-screen" aria-hidden="true">
            <p class="shop-screen-head">
              <b><?= $v->txt($contentPage . '.espace.onglet_2_ecran_titre') ?></b>
              <span><?= $v->txt($contentPage . '.espace.onglet_2_ecran_meta') ?></span>
              <em><?= $v->txt($contentPage . '.espace.onglet_2_ecran_cta') ?></em>
            </p>
            <div class="shop-stock">
              <?php foreach ($stockItems as $stock): ?>
              <p<?php if ($stock['low']): ?> class="is-low"<?php endif; ?>>
                <i><?= $v->site_image($contentPage . '.ouverture.demo_prod_' . $stock['n'] . '_image') ?></i>
                <b><?= $v->txt($contentPage . '.ouverture.demo_prod_' . $stock['n'] . '_nom') ?></b>
                <span class="shop-stock-track"><u class="<?= $v->attr($stock['bar']) ?>"></u></span>
                <span class="shop-stock-qty"><?= $v->txt($contentPage . '.espace.stock_' . $stock['n'] . '_quantite') ?></span>
              </p>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </li>
      <li data-tab-item>
        <button type="button" data-tab-trigger="2" aria-expanded="false" aria-controls="shop-tab-panel-2">
          <span><?= $v->txt($contentPage . '.espace.onglet_3_libelle') ?></span>
          <b class="service-drop" aria-hidden="true"></b>
        </button>
        <div id="shop-tab-panel-2" class="shop-tab-panel" data-tab-panel>
          <svg class="site-watermark shop-wm-tab" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.espace.onglet_3_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.espace.onglet_3_texte') ?></p>
          </div>
          <div class="shop-screen" aria-hidden="true">
            <p class="shop-screen-head">
              <b><?= $v->txt($contentPage . '.espace.onglet_3_ecran_titre') ?></b>
              <span><?= $v->txt($contentPage . '.espace.onglet_3_ecran_meta') ?></span>
              <em><?= $v->txt($contentPage . '.espace.onglet_3_ecran_cta') ?></em>
            </p>
            <div class="shop-promo">
              <div>
                <?php for ($f = 1; $f <= 4; $f++): ?>
                <p class="shop-field-row">
                  <span><?= $v->txt($contentPage . '.espace.promo_' . $f . '_label') ?></span>
                  <b><?= $v->txt($contentPage . '.espace.promo_' . $f . '_valeur') ?></b>
                </p>
                <?php endfor; ?>
              </div>
              <div class="shop-promo-preview">
                <i><?= $v->site_image($contentPage . '.espace.promo_apercu_image') ?></i>
                <b><?= $v->txt($contentPage . '.espace.promo_apercu_nom') ?></b>
                <p><s><?= $v->txt($contentPage . '.espace.promo_apercu_ancien') ?></s><b><?= $v->txt($contentPage . '.espace.promo_apercu_nouveau') ?></b></p>
                <small><?= $v->txt($contentPage . '.espace.promo_apercu_legende') ?></small>
              </div>
            </div>
          </div>
        </div>
      </li>
      <li data-tab-item>
        <button type="button" data-tab-trigger="3" aria-expanded="false" aria-controls="shop-tab-panel-3">
          <span><?= $v->txt($contentPage . '.espace.onglet_4_libelle') ?></span>
          <b class="service-drop" aria-hidden="true"></b>
        </button>
        <div id="shop-tab-panel-3" class="shop-tab-panel" data-tab-panel>
          <svg class="site-watermark shop-wm-tab" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
          <div>
            <h3 class="site-title"><?= $v->txt($contentPage . '.espace.onglet_4_titre') ?></h3>
            <p><?= $v->txt($contentPage . '.espace.onglet_4_texte') ?></p>
          </div>
          <div class="shop-screen" aria-hidden="true">
            <p class="shop-screen-head">
              <b><?= $v->txt($contentPage . '.espace.onglet_4_ecran_titre') ?></b>
              <span><?= $v->txt($contentPage . '.espace.onglet_4_ecran_meta') ?></span>
              <em><?= $v->txt($contentPage . '.espace.onglet_4_ecran_cta') ?></em>
            </p>
            <div class="shop-table shop-table--invoices">
              <p class="shop-table-head">
                <?php for ($c = 1; $c <= 4; $c++): ?>
                <span><?= $v->txt($contentPage . '.espace.onglet_4_col_' . $c) ?></span>
                <?php endfor; ?>
              </p>
              <?php for ($n = 1; $n <= 5; $n++): ?>
              <p>
                <span><?= $v->txt($contentPage . '.espace.fac_' . $n . '_num') ?></span>
                <span><?= $v->txt($contentPage . '.espace.fac_' . $n . '_client') ?></span>
                <span><?= $v->txt($contentPage . '.espace.fac_' . $n . '_tva') ?></span>
                <span><?= $v->txt($contentPage . '.espace.fac_' . $n . '_total') ?></span>
              </p>
              <?php endfor; ?>
            </div>
          </div>
        </div>
      </li>
    </ul>
  </div>
</section>
