<?php
/**
 * Section interactive « Sans réseau, le travail continue » : état initial complet rendu par le serveur.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-mobile';
$raw = static fn (string $key) => html_entity_decode($v->txt($contentPage . '.hors_reseau.' . $key), ENT_QUOTES, 'UTF-8');
$title = $raw('titre');
$badgeWait = $raw('badge_attente');
$initialBadge = str_replace('{n}', '1', $badgeWait);
$tasks = [
    ['index' => 0, 'num' => 1, 'initialState' => 'is-wait', 'initialSub' => 'tache_gardee', 'initialOffice' => 'bureau_etat_attente'],
    ['index' => 1, 'num' => 2, 'initialState' => '', 'initialSub' => 'tache_2_afaire', 'initialOffice' => 'bureau_etat_afaire'],
    ['index' => 2, 'num' => 3, 'initialState' => '', 'initialSub' => 'tache_3_afaire', 'initialOffice' => 'bureau_etat_afaire'],
];
?>
<section class="mobile-offline" data-module="offline-demo"
  data-btn-off="<?= $v->attr($raw('btn_coupe')) ?>"
  data-btn-on="<?= $v->attr($raw('btn_retabli')) ?>"
  data-badge-on="<?= $v->attr($raw('badge_en_ligne')) ?>"
  data-badge-wait="<?= $v->attr($badgeWait) ?>"
  data-badge-off="<?= $v->attr($raw('badge_hors_reseau')) ?>"
  data-task-todo-0="<?= $v->attr($raw('tache_1_afaire')) ?>"
  data-task-todo-1="<?= $v->attr($raw('tache_2_afaire')) ?>"
  data-task-todo-2="<?= $v->attr($raw('tache_3_afaire')) ?>"
  data-task-saved="<?= $v->attr($raw('tache_gardee')) ?>"
  data-task-sent="<?= $v->attr($raw('tache_envoyee')) ?>"
  data-office-none="<?= $v->attr($raw('bureau_rien')) ?>"
  data-office-one="<?= $v->attr($raw('bureau_un')) ?>"
  data-office-many="<?= $v->attr($raw('bureau_plusieurs')) ?>"
  data-office-all="<?= $v->attr($raw('bureau_tout')) ?>"
  data-state-todo="<?= $v->attr($raw('bureau_etat_afaire')) ?>"
  data-state-wait="<?= $v->attr($raw('bureau_etat_attente')) ?>"
  data-state-done="<?= $v->attr($raw('bureau_etat_recu')) ?>">
  <div class="site-wrap">
    <div class="mobile-offline-grid">
      <div>
        <?= $v->partial('site/components/animated_title', [
            'tag' => 'h2',
            'class' => 'site-title site-h2',
            'text' => $title,
        ]) ?>
        <p class="service-muted"><?= $v->txt($contentPage . '.hors_reseau.introduction') ?></p>
        <p class="mobile-offline-hint"><?= $v->txt($contentPage . '.hors_reseau.consigne') ?></p>
        <button type="button" class="mobile-switch is-off" role="switch" aria-checked="false" data-offline-switch><i></i><span data-offline-switch-label><?= $v->txt($contentPage . '.hors_reseau.btn_coupe') ?></span></button>
      </div>
      <div class="mobile-offline-phone">
        <div class="mobile-phone mobile-phone--story">
          <p class="mobile-status"><span><?= $v->txt($contentPage . '.hors_reseau.heure') ?></span><i></i></p>
          <div class="mobile-screen is-off" data-offline-screen>
            <p class="mobile-badge" data-offline-badge><?= $v->typo($initialBadge) ?></p>
            <p class="mobile-greet"><span><?= $v->txt($contentPage . '.hors_reseau.intervention_surtitre') ?></span><b><?= $v->txt($contentPage . '.hors_reseau.intervention_titre') ?></b></p>
            <?php foreach ($tasks as $task): ?>
            <button type="button" class="mobile-task<?= $v->attr($task['initialState'] !== '' ? ' ' . $task['initialState'] : '') ?>" data-offline-task="<?= $v->attr((string) $task['index']) ?>"><i><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i><span><b><?= $v->txt($contentPage . '.hors_reseau.tache_' . $task['num'] . '_titre') ?></b><small data-offline-task-sub="<?= $v->attr((string) $task['index']) ?>"><?= $v->txt($contentPage . '.hors_reseau.' . $task['initialSub']) ?></small></span></button>
            <?php endforeach; ?>
            <button type="button" class="mobile-reset" data-offline-reset><?= $v->txt($contentPage . '.hors_reseau.btn_recommencer') ?></button>
          </div>
        </div>
      </div>
      <div class="mobile-office">
        <p class="mobile-office-kicker"><?= $v->txt($contentPage . '.hors_reseau.bureau_surtitre') ?></p>
        <h3 class="site-title" data-offline-office-title><?= $v->txt($contentPage . '.hors_reseau.bureau_rien') ?></h3>
        <ul aria-live="polite">
          <?php foreach ($tasks as $task): ?>
          <li<?php if ($task['initialState'] !== ''): ?> class="<?= $v->attr($task['initialState']) ?>"<?php endif; ?> data-offline-office-item="<?= $v->attr((string) $task['index']) ?>"><i></i><span><?= $v->txt($contentPage . '.hors_reseau.tache_' . $task['num'] . '_titre') ?></span><small data-offline-office-state="<?= $v->attr((string) $task['index']) ?>"><?= $v->txt($contentPage . '.hors_reseau.' . $task['initialOffice']) ?></small></li>
          <?php endforeach; ?>
        </ul>
        <svg class="site-watermark mobile-wm-dark" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
      </div>
    </div>
  </div>
</section>
