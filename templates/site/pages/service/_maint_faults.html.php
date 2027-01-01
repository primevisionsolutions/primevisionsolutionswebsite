<?php
/**
 * Section interactive « Trois pannes. Trouvez-les » : site d'exemple à réparer, trois pannes rendues par le serveur.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-maint';
$base = $contentPage . '.pannes.';
$raw = static fn (string $key) => html_entity_decode($v->txt($base . $key), ENT_QUOTES, 'UTF-8');
$brokenLabel = static fn (int $number) => str_replace('{nom}', $raw('panne_' . $number . '_nom'), $raw('format_en_panne'));
$sectionTitle = $raw('titre');
?>
<section class="maint-faults">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $sectionTitle,
      ]) ?>
      <p class="service-muted"><?= $v->txt($base . 'introduction') ?></p>
    </div>
    <div class="maint-faults-stage" data-module="find-the-faults" data-label-broken="<?= $v->txt($base . 'format_en_panne') ?>" data-label-fixed="<?= $v->txt($base . 'format_repare') ?>" data-count="<?= $v->txt($base . 'format_compteur') ?>" data-count-one="<?= $v->txt($base . 'compteur_singulier') ?>" data-count-many="<?= $v->txt($base . 'compteur_pluriel') ?>" data-start-title="<?= $v->txt($base . 'depart_titre') ?>" data-start-text="<?= $v->txt($base . 'depart_texte') ?>">
      <div class="maint-browser">
        <div class="maint-browser-bar">
          <i></i><i></i><i></i>
          <button type="button" class="maint-fault maint-fault--lock is-broken" data-fault data-name="<?= $v->txt($base . 'panne_1_nom') ?>" data-title="<?= $v->txt($base . 'panne_1_titre') ?>" data-text="<?= $v->txt($base . 'panne_1_texte') ?>" aria-label="<?= $v->attr($brokenLabel(1)) ?>">
            <span class="maint-fault-broken"><b class="service-drop" aria-hidden="true"></b><b><?= $v->txt($base . 'certificat_panne') ?></b></span>
            <span class="maint-fault-fixed"><b class="service-drop" aria-hidden="true"></b><b><?= $v->txt($base . 'certificat_repare') ?></b></span>
          </button>
          <em><?= $v->txt($base . 'adresse') ?></em>
        </div>
        <div class="maint-site">
          <div class="maint-site-menu">
            <b><?= $v->txt($base . 'site_nom') ?></b>
            <p><?php for ($m = 1; $m <= 4; $m++): ?><span><?= $v->txt($base . 'menu_' . $m) ?></span><?php endfor; ?></p>
          </div>
          <div class="maint-site-body">
            <div>
              <p class="maint-big-title"><?= $v->txt($base . 'accroche') ?></p>
              <p><?= $v->txt($base . 'presentation') ?></p>
              <ul>
                <?php for ($m = 1; $m <= 3; $m++): ?>
                <li><b><?= $v->txt($base . 'mission_' . $m . '_nom') ?></b><?= $v->txt($base . 'mission_' . $m . '_texte') ?></li>
                <?php endfor; ?>
              </ul>
            </div>
            <div>
              <button type="button" class="maint-fault maint-fault--booking is-broken" data-fault data-name="<?= $v->txt($base . 'panne_2_nom') ?>" data-title="<?= $v->txt($base . 'panne_2_titre') ?>" data-text="<?= $v->txt($base . 'panne_2_texte') ?>" aria-label="<?= $v->attr($brokenLabel(2)) ?>">
                <span class="maint-fault-broken"><b><?= $v->txt($base . 'rendez_vous_titre') ?></b><em><b class="service-drop" aria-hidden="true"></b><?= $v->txt($base . 'rendez_vous_panne') ?></em></span>
                <span class="maint-fault-fixed"><b><?= $v->txt($base . 'rendez_vous_titre') ?></b><?php for ($c = 1; $c <= 3; $c++): ?><u><?= $v->txt($base . 'creneau_' . $c . '_jour') ?><br><?= $v->txt($base . 'creneau_' . $c . '_heure') ?></u><?php endfor; ?></span>
              </button>
              <button type="button" class="maint-fault maint-fault--message is-broken" data-fault data-name="<?= $v->txt($base . 'panne_3_nom') ?>" data-title="<?= $v->txt($base . 'panne_3_titre') ?>" data-text="<?= $v->txt($base . 'panne_3_texte') ?>" aria-label="<?= $v->attr($brokenLabel(3)) ?>">
                <span class="maint-fault-broken"><b><?= $v->txt($base . 'message_titre') ?></b><s><?= $v->txt($base . 'message_exemple') ?></s><em><b class="service-drop" aria-hidden="true"></b><?= $v->txt($base . 'message_panne') ?></em></span>
                <span class="maint-fault-fixed"><b><?= $v->txt($base . 'message_titre') ?></b><s><?= $v->txt($base . 'message_exemple') ?></s><em><b class="service-drop" aria-hidden="true"></b><?= $v->txt($base . 'message_repare') ?></em></span>
              </button>
            </div>
          </div>
        </div>
      </div>
      <div class="maint-verdict" data-fault-verdict aria-live="polite">
        <svg class="site-watermark maint-wm" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
        <p class="maint-verdict-count"><b data-fault-count><?= $v->e(str_replace('{n}', '0', $raw('format_compteur'))) ?></b><span data-fault-word><?= $v->txt($base . 'compteur_singulier') ?></span></p>
        <p class="maint-big-title" data-fault-title><?= $v->txt($base . 'depart_titre') ?></p>
        <p data-fault-text><?= $v->txt($base . 'depart_texte') ?></p>
        <button type="button" class="maint-reset" data-fault-reset><?= $v->txt($base . 'bouton_reprise') ?></button>
      </div>
    </div>
  </div>
</section>
