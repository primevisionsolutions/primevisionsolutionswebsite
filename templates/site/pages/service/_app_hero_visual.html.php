<?php
/**
 * Visuel d'ouverture de la page application sur mesure : comparateur animé tableur / Verrières Dumont et photo d'équipe.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-app';
$xlRows = $v->txt_items($contentPage . '.ouverture.xl_lignes');
$kanban = [
    ['n' => 1, 'cards' => ['a', 'b']],
    ['n' => 2, 'cards' => ['a', 'b']],
    ['n' => 3, 'cards' => ['a', 'b']],
    ['n' => 4, 'cards' => ['a']],
];
?>
<div class="app-hero-visual">
  <div class="app-screen-box" aria-hidden="true">
    <svg class="site-watermark app-wm-hero" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
    <div class="app-window">
      <div class="app-excel">
        <p class="app-excel-bar"><b><?= $v->txt($contentPage . '.ouverture.xl_fichier') ?></b><span><?= $v->txt($contentPage . '.ouverture.xl_statut') ?></span></p>
        <div class="app-excel-grid">
          <p class="app-excel-head"><i></i><span><?= $v->txt($contentPage . '.ouverture.xl_col_1') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_col_2') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_col_3') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_col_4') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_col_5') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_col_6') ?></span></p>
          <?php foreach ($xlRows as $row): ?>
          <?php $errCols = array_map('trim', explode(',', (string) ($row['err'] ?? ''))); ?>
          <p><i><?= $v->e((string) ($row['num'] ?? '')) ?></i><?php for ($c = 1; $c <= 6; $c++): ?><span<?php if (in_array((string) $c, $errCols, true)): ?> class="is-error"<?php endif; ?>><?= $v->e((string) ($row['c' . $c] ?? '')) ?></span><?php endfor; ?></p>
          <?php endforeach; ?>
        </div>
        <p class="app-excel-tabs"><span><?= $v->txt($contentPage . '.ouverture.xl_onglet_1') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_onglet_2') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_onglet_3') ?></span><span><?= $v->txt($contentPage . '.ouverture.xl_onglet_4') ?></span></p>
      </div>
      <div class="app-ui">
        <div class="app-sidebar">
          <b><b class="service-drop"></b><?= $v->txt($contentPage . '.ouverture.ap_nom') ?></b>
          <span class="is-active"><?= $v->txt($contentPage . '.ouverture.ap_nav_1') ?></span>
          <span><?= $v->txt($contentPage . '.ouverture.ap_nav_2') ?></span>
          <span><?= $v->txt($contentPage . '.ouverture.ap_nav_3') ?></span>
          <span><?= $v->txt($contentPage . '.ouverture.ap_nav_4') ?></span>
          <span><?= $v->txt($contentPage . '.ouverture.ap_nav_5') ?></span>
        </div>
        <div class="app-main">
          <p class="app-screen-head"><b><?= $v->txt($contentPage . '.ouverture.ap_titre') ?></b><span><?= $v->txt($contentPage . '.ouverture.ap_meta') ?></span><em><?= $v->txt($contentPage . '.ouverture.ap_cta') ?></em></p>
          <div class="app-kanban">
            <?php foreach ($kanban as $col): ?>
            <div>
              <p class="app-kanban-head"><b><?= $v->txt($contentPage . '.ouverture.kb_' . $col['n'] . '_titre') ?></b><span><?= $v->txt($contentPage . '.ouverture.kb_' . $col['n'] . '_nb') ?></span></p>
              <?php foreach ($col['cards'] as $card): ?>
              <div class="app-kanban-card"><b><?= $v->txt($contentPage . '.ouverture.kb_' . $col['n'] . '_' . $card . '_titre') ?></b><small><?= $v->txt($contentPage . '.ouverture.kb_' . $col['n'] . '_' . $card . '_detail') ?></small><p><span><?= $v->txt($contentPage . '.ouverture.kb_' . $col['n'] . '_' . $card . '_date') ?></span><u><?= $v->txt($contentPage . '.ouverture.kb_' . $col['n'] . '_' . $card . '_init') ?></u></p></div>
              <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
          </div>
          <p class="app-alert"><b class="service-drop"></b><b><?= $v->txt($contentPage . '.ouverture.ap_alerte_titre') ?></b><span><?= $v->txt($contentPage . '.ouverture.ap_alerte_texte') ?></span></p>
        </div>
      </div>
      <b class="app-divider"><i></i></b>
    </div>
  </div>
  <div class="app-hero-photo">
    <?= $v->site_image($contentPage . '.ouverture.photo', ['eager' => true]) ?>
  </div>
</div>
