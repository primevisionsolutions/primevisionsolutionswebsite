<?php
/**
 * Section interactive « Corrigez cet écran vous-même » : cinq défauts à corriger en direct sur Cinéma Ondine.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-ux';
$raw = static fn (string $key) => html_entity_decode($v->txt($contentPage . '.corriger.' . $key), ENT_QUOTES, 'UTF-8');
$title = $raw('titre');
$countSingular = $raw('compteur_singulier');
$initialCount = str_replace('{n}', '0', $countSingular);
?>
<section class="ux-audit">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $title,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.corriger.introduction') ?></p>
    </div>
    <div class="ux-audit-stage" data-module="fix-the-screen"
      data-init-title="<?= $v->attr($raw('init_titre')) ?>"
      data-init-body="<?= $v->attr($raw('init_texte')) ?>"
      data-done-title="<?= $v->attr($raw('fin_titre')) ?>"
      data-done-body="<?= $v->attr($raw('fin_texte')) ?>"
      data-count-singular="<?= $v->attr($countSingular) ?>"
      data-count-plural="<?= $v->attr($raw('compteur_pluriel')) ?>"
      data-count-done="<?= $v->attr($raw('compteur_fin')) ?>"
      data-btn-fix="<?= $v->attr($raw('btn_corriger')) ?>"
      data-btn-reset="<?= $v->attr($raw('btn_recommencer')) ?>"
      data-title-a="<?= $v->attr($raw('defaut_a_titre')) ?>"
      data-body-a="<?= $v->attr($raw('defaut_a_texte')) ?>"
      data-title-b="<?= $v->attr($raw('defaut_b_titre')) ?>"
      data-body-b="<?= $v->attr($raw('defaut_b_texte')) ?>"
      data-title-c="<?= $v->attr($raw('defaut_c_titre')) ?>"
      data-body-c="<?= $v->attr($raw('defaut_c_texte')) ?>"
      data-title-d="<?= $v->attr($raw('defaut_d_titre')) ?>"
      data-body-d="<?= $v->attr($raw('defaut_d_texte')) ?>"
      data-title-e="<?= $v->attr($raw('defaut_e_titre')) ?>"
      data-body-e="<?= $v->attr($raw('defaut_e_texte')) ?>">
      <svg class="site-watermark ux-wm-audit" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
      <div class="ux-audit-meta">
        <div aria-live="polite">
          <h3 class="site-title" data-fix-title><?= $v->txt($contentPage . '.corriger.init_titre') ?></h3>
          <p data-fix-body><?= $v->txt($contentPage . '.corriger.init_texte') ?></p>
        </div>
        <p class="ux-progress" aria-label="<?= $v->attr($initialCount) ?>" data-fix-progress><?php for ($i = 0; $i < 5; $i++): ?><i data-fix-dot="<?= $v->attr((string) $i) ?>"></i><?php endfor; ?><span data-fix-count><?= $v->typo($initialCount) ?></span></p>
        <button type="button" class="service-btn-outline" data-fix-all><?= $v->txt($contentPage . '.corriger.btn_corriger') ?></button>
      </div>
      <div class="ux-form" data-fix-form>
        <p class="ux-brand"><?= $v->txt($contentPage . '.corriger.form_marque') ?></p>
        <p class="ux-headline"><?= $v->txt($contentPage . '.corriger.form_titre') ?></p>
        <div class="ux-error"><?= $v->txt($contentPage . '.corriger.form_erreur') ?><button type="button" class="ux-hotspot" aria-pressed="false" aria-label="<?= $v->attr($raw('defaut_d_aria')) ?>" data-fix-btn="3"><b></b><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></button></div>
        <div class="ux-summary"><?= $v->txt($contentPage . '.corriger.form_resume') ?><button type="button" class="ux-hotspot" aria-pressed="false" aria-label="<?= $v->attr($raw('defaut_a_aria')) ?>" data-fix-btn="0"><b></b><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></button></div>
        <div class="ux-fields">
          <button type="button" class="ux-hotspot" aria-pressed="false" aria-label="<?= $v->attr($raw('defaut_b_aria')) ?>" data-fix-btn="1"><b></b><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></button>
          <div class="ux-field is-extra"><span><?= $v->txt($contentPage . '.corriger.champ_1_label') ?></span><i><?= $v->txt($contentPage . '.corriger.champ_1_val') ?></i></div>
          <div class="ux-field is-extra"><span><?= $v->txt($contentPage . '.corriger.champ_2_label') ?></span><i></i></div>
          <div class="ux-field"><span><?= $v->txt($contentPage . '.corriger.champ_3_label') ?></span><i><?= $v->txt($contentPage . '.corriger.champ_3_val') ?></i></div>
          <div class="ux-field is-extra"><span><?= $v->txt($contentPage . '.corriger.champ_4_label') ?></span><i></i></div>
          <div class="ux-field is-extra"><span><?= $v->txt($contentPage . '.corriger.champ_5_label') ?></span><i></i></div>
          <div class="ux-field is-extra"><span><?= $v->txt($contentPage . '.corriger.champ_6_label') ?></span><i></i></div>
          <div class="ux-field is-mail"><span><?= $v->txt($contentPage . '.corriger.champ_7_label') ?></span><i><?= $v->txt($contentPage . '.corriger.champ_7_val') ?></i><small><?= $v->txt($contentPage . '.corriger.champ_7_erreur') ?></small><button type="button" class="ux-hotspot is-after" aria-pressed="false" aria-label="<?= $v->attr($raw('defaut_d_aria')) ?>" data-fix-btn="3"><b></b><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></button></div>
        </div>
        <div class="ux-total"><span class="is-before"><?= $v->txt($contentPage . '.corriger.frais_texte') ?></span><span class="is-after"><b><?= $v->txt($contentPage . '.corriger.total_label') ?></b><b><?= $v->txt($contentPage . '.corriger.total_prix') ?></b></span><button type="button" class="ux-hotspot" aria-pressed="false" aria-label="<?= $v->attr($raw('defaut_c_aria')) ?>" data-fix-btn="2"><b></b><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></button></div>
        <div class="ux-actions"><span class="is-cancel"><?= $v->txt($contentPage . '.corriger.btn_annuler') ?></span><span class="is-before"><?= $v->txt($contentPage . '.corriger.btn_valider') ?></span><span class="is-after"><?= $v->txt($contentPage . '.corriger.btn_payer') ?></span><button type="button" class="ux-hotspot" aria-pressed="false" aria-label="<?= $v->attr($raw('defaut_e_aria')) ?>" data-fix-btn="4"><b></b><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></button></div>
      </div>
    </div>
  </div>
</section>
