<?php
/**
 * Section 1 : ouverture de l'audit gratuit avec formulaire d'URL, exemples et goutte de progression.
 */
$prefillUrl = is_string($prefillUrl ?? null) ? $prefillUrl : '';
?>
<section class="audit-hero">
  <svg class="site-watermark audit-hero-watermark" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
  <div class="site-wrap">
    <?= $v->partial('site/components/breadcrumb', [
        'items' => [
            ['label' => html_entity_decode($v->txt('audit.seo.fil_accueil'), ENT_QUOTES, 'UTF-8'), 'url' => '/'],
            ['label' => html_entity_decode($v->txt('audit.seo.fil_ariane'), ENT_QUOTES, 'UTF-8'), 'url' => ''],
        ],
    ]) ?>
    <div class="audit-hero-grid">
      <div>
        <?= $v->partial('site/components/animated_title', [
            'tag' => 'h1',
            'class' => 'site-title',
            'text' => html_entity_decode($v->txt('audit.hero.titre'), ENT_QUOTES, 'UTF-8'),
            'withDot' => true,
        ]) ?>
        <p class="audit-hero-lead"><?= $v->txt('audit.hero.intro') ?></p>

        <form class="audit-form" action="/audit-run" method="post" data-audit-form>
          <?= $v->csrf('audit_run') ?>
          <label for="audit-hero-url"><?= $v->txt('audit.hero.label_url') ?></label>
          <div class="audit-form-bar">
            <input id="audit-hero-url" name="url" type="text" inputmode="url" autocomplete="url" maxlength="400" placeholder="<?= $v->txt('audit.hero.placeholder_url') ?>" value="<?= $v->attr($prefillUrl) ?>" required>
            <button class="site-btn-arrow site-btn-arrow--amber" type="submit" data-audit-submit>
              <span><?= $v->txt('audit.hero.bouton') ?></span>
              <i><svg aria-hidden="true" width="13" height="13" viewBox="0 0 13 13"><path d="M2 11L11 2M4 2h7v7" fill="none" stroke="currentColor" stroke-width="1.7"/></svg></i>
            </button>
          </div>
          <noscript><p class="audit-noscript"><?= $v->txt('audit.hero.noscript') ?></p></noscript>
        </form>

        <p class="audit-examples">
          <span><?= $v->txt('audit.hero.exemples_prefixe') ?></span>
          <button type="button" data-audit-example="0"><?= $v->txt('audit.hero.exemple_vitrine') ?></button>
          <button type="button" data-audit-example="1"><?= $v->txt('audit.hero.exemple_boutique') ?></button>
        </p>

        <div class="audit-hero-note">
          <p><?= $v->txt('audit.hero.note') ?></p>
          <?= $v->partial('site/components/motion_toggle') ?>
        </div>
      </div>

      <div class="audit-drop-col">
        <div class="audit-drop audit-drop--hero" aria-hidden="true" data-audit-hero-drop>
          <p class="audit-drop-num"><b data-audit-hero-val><?= $v->txt('audit.hero.goutte_chiffre') ?></b><span data-audit-hero-sub><?= $v->txt('audit.hero.goutte_legende') ?></span></p>
          <i class="audit-drop-wave"></i>
          <div class="audit-drop-liquid">
            <p class="audit-drop-num"><b data-audit-hero-val-liq><?= $v->txt('audit.hero.goutte_chiffre') ?></b><span data-audit-hero-sub-liq><?= $v->txt('audit.hero.goutte_legende') ?></span></p>
          </div>
        </div>
        <div class="audit-drop-status" role="status" data-audit-status-wrap>
          <p data-audit-status><?= $v->txt('audit.hero.statut_initial') ?></p>
          <a class="site-link" href="#rapport" data-audit-jump><span class="site-link-underline"><?= $v->txt('audit.hero.lien_rapport') ?></span></a>
        </div>
      </div>
    </div>
  </div>
</section>
