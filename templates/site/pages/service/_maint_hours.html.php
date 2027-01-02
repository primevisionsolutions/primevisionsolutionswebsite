<?php
/**
 * Section « Deux heures, c'est déjà beaucoup » : exemples de demandes des forfaits de deux et cinq heures.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-maint';
$base = $contentPage . '.heures.';
$sectionTitle = html_entity_decode($v->txt($base . 'titre'), ENT_QUOTES, 'UTF-8');
?>
<section class="maint-hours">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $sectionTitle,
      ]) ?>
      <p class="service-muted"><?= $v->txt($base . 'introduction') ?></p>
    </div>
    <div class="maint-hours-grid">
      <div class="maint-pack">
        <h3><b><?= $v->txt($base . 'forfait_1_duree') ?></b><span><?= $v->txt($base . 'forfait_1_nom') ?></span></h3>
        <ul>
          <li>
            <div class="maint-mock" aria-hidden="true">
              <div class="maint-news">
                <small><?= $v->txt($base . 'actualite_date') ?></small>
                <b class="maint-big-title"><?= $v->txt($base . 'actualite_titre') ?></b>
                <p><?= $v->txt($base . 'actualite_texte') ?></p>
                <ul>
                  <li><?= $v->txt($base . 'actualite_ligne_1') ?></li>
                  <li><?= $v->txt($base . 'actualite_ligne_2') ?></li>
                </ul>
                <u><?= $v->txt($base . 'actualite_bouton') ?></u>
              </div>
            </div>
            <p class="maint-pack-label"><b><?= $v->txt($base . 'demande_1_nom') ?></b><span><?= $v->txt($base . 'demande_1_duree') ?></span></p>
          </li>
          <li>
            <div class="maint-mock" aria-hidden="true">
              <div class="maint-rows">
                <p><span><?= $v->txt($base . 'horaire_1_jour') ?></span><b><?= $v->txt($base . 'horaire_1_valeur') ?></b></p>
                <p><span><?= $v->txt($base . 'horaire_2_jour') ?></span><b class="maint-swap"><i><?= $v->txt($base . 'horaire_2_avant') ?></i><i><?= $v->txt($base . 'horaire_2_apres') ?></i></b></p>
                <p><span><?= $v->txt($base . 'horaire_3_jour') ?></span><b class="maint-swap"><i><?= $v->txt($base . 'horaire_3_avant') ?></i><i><?= $v->txt($base . 'horaire_3_apres') ?></i></b></p>
              </div>
            </div>
            <p class="maint-pack-label"><b><?= $v->txt($base . 'demande_2_nom') ?></b><span><?= $v->txt($base . 'demande_2_duree') ?></span></p>
          </li>
          <li>
            <div class="maint-mock" aria-hidden="true">
              <div class="maint-rows maint-rows--price">
                <p><span><?= $v->txt($base . 'tarif_1_nom') ?></span><b class="maint-swap"><i><?= $v->txt($base . 'tarif_1_avant') ?></i><i><?= $v->txt($base . 'tarif_1_apres') ?></i></b></p>
                <p><span><?= $v->txt($base . 'tarif_2_nom') ?></span><b><?= $v->txt($base . 'tarif_2_valeur') ?></b></p>
              </div>
            </div>
            <p class="maint-pack-label"><b><?= $v->txt($base . 'demande_3_nom') ?></b><span><?= $v->txt($base . 'demande_3_duree') ?></span></p>
          </li>
        </ul>
      </div>
      <div class="maint-pack maint-pack--dark">
        <svg class="site-watermark maint-wm" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
        <h3><b><?= $v->txt($base . 'forfait_2_duree') ?></b><span><?= $v->txt($base . 'forfait_2_nom') ?></span></h3>
        <ul>
          <li class="is-tall">
            <div class="maint-mock" aria-hidden="true">
              <div class="maint-window">
                <p class="maint-window-bar"><i></i><i></i><i></i><span><?= $v->txt($base . 'page_onglet') ?></span></p>
                <div class="maint-window-view">
                  <div class="maint-window-scroll">
                    <p class="maint-window-menu"><b><?= $v->txt($base . 'page_site') ?></b><span><?= $v->txt($base . 'page_menu') ?></span></p>
                    <b class="maint-big-title"><?= $v->txt($base . 'page_titre') ?></b>
                    <p><?= $v->txt($base . 'page_texte') ?></p>
                    <u><?= $v->txt($base . 'page_bouton_1') ?></u>
                    <ol>
                      <?php for ($e = 1; $e <= 3; $e++): ?>
                      <li><b><?= $v->txt($base . 'page_etape_' . $e . '_titre') ?></b><?= $v->txt($base . 'page_etape_' . $e . '_texte') ?></li>
                      <?php endfor; ?>
                    </ol>
                    <div class="maint-window-note"><b><?= $v->txt($base . 'page_note_titre') ?></b><p><?= $v->txt($base . 'page_note_texte') ?></p></div>
                    <div class="maint-rows">
                      <?php for ($p = 1; $p <= 3; $p++): ?>
                      <p><span><?= $v->txt($base . 'page_formule_' . $p . '_nom') ?></span><b><?= $v->txt($base . 'page_formule_' . $p . '_valeur') ?></b></p>
                      <?php endfor; ?>
                    </div>
                    <u><?= $v->txt($base . 'page_bouton_2') ?></u>
                  </div>
                </div>
              </div>
            </div>
            <p class="maint-pack-label"><b><?= $v->txt($base . 'demande_4_nom') ?></b><span><?= $v->txt($base . 'demande_4_duree') ?></span></p>
          </li>
          <li>
            <div class="maint-mock" aria-hidden="true">
              <div class="maint-form">
                <p><small><?= $v->txt($base . 'formulaire_1_nom') ?></small><b><?= $v->txt($base . 'formulaire_1_valeur') ?></b></p>
                <p><small><?= $v->txt($base . 'formulaire_2_nom') ?></small><b><i class="maint-typing"><?= $v->txt($base . 'formulaire_2_valeur') ?></i></b></p>
                <u><?= $v->txt($base . 'formulaire_bouton') ?></u>
              </div>
            </div>
            <p class="maint-pack-label"><b><?= $v->txt($base . 'demande_5_nom') ?></b><span><?= $v->txt($base . 'demande_5_duree') ?></span></p>
          </li>
          <li>
            <div class="maint-mock" aria-hidden="true">
              <div class="maint-banner">
                <b class="service-drop"></b>
                <p><b><?= $v->txt($base . 'annonce_titre') ?></b><?= $v->txt($base . 'annonce_texte') ?></p>
              </div>
            </div>
            <p class="maint-pack-label"><b><?= $v->txt($base . 'demande_6_nom') ?></b><span><?= $v->txt($base . 'demande_6_duree') ?></span></p>
          </li>
          <li>
            <div class="maint-mock" aria-hidden="true">
              <div class="maint-questions">
                <p><b><?= $v->txt($base . 'reponse_1_question') ?></b><span><?= $v->txt($base . 'reponse_1_texte') ?></span></p>
                <p><b><?= $v->txt($base . 'reponse_2_question') ?></b></p>
                <p><b><?= $v->txt($base . 'reponse_3_question') ?></b></p>
              </div>
            </div>
            <p class="maint-pack-label"><b><?= $v->txt($base . 'demande_7_nom') ?></b><span><?= $v->txt($base . 'demande_7_duree') ?></span></p>
          </li>
        </ul>
      </div>
    </div>
    <p class="maint-hours-note service-caption"><?= $v->txt($base . 'note') ?></p>
  </div>
</section>
