<?php
/**
 * Section 2 : rapport interactif pré-rempli avec l'exemple « Site vitrine » et remplaçable par un rapport réel.
 */
$points = is_array($points ?? null) ? $points : [];
$vitrine = is_array($vitrine ?? null) ? $vitrine : [];
$pillars = is_array($pillars ?? null) ? $pillars : [];
$total = (int) ($vitrine['total'] ?? 0);
$counts = is_array($vitrine['counts'] ?? null) ? $vitrine['counts'] : [0, 0, 0];
$priorityIndices = is_array($vitrine['priorityIndices'] ?? null) ? $vitrine['priorityIndices'] : [];
$priorityMax = (int) ($vitrine['priorityMax'] ?? 1);
$priorityTotal = (int) ($vitrine['priorityTotal'] ?? 0);
$priorityPct = $priorityMax > 0 ? (int) round(($priorityTotal / $priorityMax) * 100) : 0;
$incompleteCount = count(array_filter($priorityIndices, static fn (int $idx): bool => (int) ($points[$idx]['examples'][0]['pts'] ?? 0) < (int) ($points[$idx]['max'] ?? 0)));
$verdictKey = $total >= 80 ? 'haut' : ($total >= 55 ? 'moyen' : 'bas');
?>
<section class="audit-report" id="rapport">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 audit-section-title',
          'text' => html_entity_decode($v->txt('audit.rapport.titre'), ENT_QUOTES, 'UTF-8'),
          'withDot' => true,
      ]) ?>
      <p class="audit-muted" data-audit-report-intro><?= $v->txt('audit.rapport.intro_exemple') ?></p>
    </div>

    <div class="audit-report-grid">
      <div class="audit-score-card">
        <svg class="site-watermark audit-score-watermark" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
        <p class="audit-switch">
          <button type="button" aria-pressed="true" data-audit-preset="0"><?= $v->txt('audit.rapport.btn_vitrine') ?></button>
          <button type="button" aria-pressed="false" data-audit-preset="1"><?= $v->txt('audit.rapport.btn_boutique') ?></button>
        </p>

        <div class="audit-drop audit-drop--panel" aria-hidden="true" data-audit-panel-drop>
          <p class="audit-drop-num"><b data-audit-score><?= $v->e((string) $total) ?></b><span><?= $v->txt('audit.hero.goutte_sur') ?></span></p>
          <i class="audit-drop-wave"></i>
          <div class="audit-drop-liquid">
            <p class="audit-drop-num"><b data-audit-score-liq><?= $v->e((string) $total) ?></b><span><?= $v->txt('audit.hero.goutte_sur') ?></span></p>
          </div>
        </div>

        <div class="audit-verdict" aria-live="polite">
          <p class="audit-big-title" data-audit-verdict-title><?= $v->txt('audit.rapport.verdict_' . $verdictKey . '_titre') ?></p>
          <p data-audit-verdict-text><?= $v->txt('audit.rapport.verdict_' . $verdictKey . '_texte') ?></p>
        </div>

        <ul class="audit-counters">
          <li><b data-audit-count="0"><?= $v->e((string) $counts[0]) ?></b><span><?= $v->txt('audit.rapport.statut_bons') ?></span></li>
          <li><b data-audit-count="1"><?= $v->e((string) $counts[1]) ?></b><span><?= $v->txt('audit.rapport.statut_ameliorer') ?></span></li>
          <li><b data-audit-count="2"><?= $v->e((string) $counts[2]) ?></b><span><?= $v->txt('audit.rapport.statut_urgents') ?></span></li>
        </ul>

        <button type="button" class="audit-reset" data-audit-reset><?= $v->txt('audit.rapport.revenir') ?></button>
      </div>

      <div class="audit-detail-card">
        <div class="audit-tabs" role="group" aria-label="<?= $v->txt('audit.rapport.onglets_aria') ?>">
          <button type="button" class="audit-tab is-active" aria-pressed="true" data-audit-tab="0">
            <i class="audit-mini-drop" data-audit-tab-drop="0"><u class="audit-mini-fill audit-fill-prio"></u></i>
            <b><?= $v->txt('audit.rapport.onglet_priorites') ?></b>
            <span data-audit-tab-val="0"><?= $v->e(str_replace('{n}', (string) $incompleteCount, $incompleteCount === 1 ? html_entity_decode($v->txt('audit.rapport.point_singulier'), ENT_QUOTES, 'UTF-8') : html_entity_decode($v->txt('audit.rapport.points_pluriel'), ENT_QUOTES, 'UTF-8'))) ?></span>
          </button>
          <?php foreach ($pillars as $index => $pillar): ?>
            <?php $tabIndex = $index + 1; ?>
          <button type="button" class="audit-tab" aria-pressed="false" data-audit-tab="<?= $v->attr((string) $tabIndex) ?>">
            <i class="audit-mini-drop" data-audit-tab-drop="<?= $v->attr((string) $tabIndex) ?>"><u class="audit-mini-fill audit-fill-<?= $v->attr($pillar['code']) ?>"></u></i>
            <b><?= $v->e((string) $pillar['label']) ?></b>
            <span data-audit-tab-val="<?= $v->attr((string) $tabIndex) ?>"><?= $v->e($pillar['points'] . '/' . $pillar['max']) ?></span>
          </button>
          <?php endforeach; ?>
        </div>

        <p class="audit-empty" data-audit-empty hidden><?= $v->txt('audit.rapport.aucun_urgent') ?></p>

        <ul class="audit-list" data-audit-list>
          <?php foreach ($points as $point): ?>
            <?php
            $idx = (int) $point['index'];
            $pts = (int) $point['examples'][0]['pts'];
            $max = (int) $point['max'];
            $val = (string) $point['examples'][0]['val'];
            $isPriority = in_array($idx, $priorityIndices, true);
            $stateClass = $pts === $max ? 'is-ok' : ($pts > 0 ? 'is-mid' : 'is-urgent');
            $badge = $pts < $max ? '+' . ($max - $pts) : $pts . '/' . $max;
            ?>
          <li class="<?= $v->attr(($isPriority ? '' : 'is-hidden ') . $stateClass) ?>" data-audit-row="<?= $v->attr((string) $idx) ?>">
            <button type="button" data-audit-toggle="<?= $v->attr((string) $idx) ?>"<?php if ($pts === $max): ?> disabled<?php endif; ?>>
              <i aria-hidden="true"><i><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i></i>
              <span class="audit-row-name">
                <b><?= $v->e((string) $point['name']) ?></b>
                <em><?= $v->e((string) $point['advice']) ?></em>
              </span>
              <span class="audit-row-val" data-audit-row-val="<?= $v->attr((string) $idx) ?>"><?= $v->e($val) ?></span>
              <span class="audit-row-pts" data-audit-row-pts="<?= $v->attr((string) $idx) ?>"><?= $v->e($badge) ?></span>
            </button>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <div class="audit-report-foot">
      <p class="service-caption" data-audit-report-note><?= $v->txt('audit.rapport.note_exemple') ?></p>
      <p class="audit-report-links">
        <a class="site-link" href="#dossier" data-audit-pdf-link><span class="site-link-underline" data-audit-pdf-label><?= $v->txt('audit.rapport.lien_pdf_exemple') ?></span></a>
        <a class="site-link" href="#relecture"><span class="site-link-underline"><?= $v->txt('audit.rapport.lien_corriger') ?></span></a>
      </p>
      <p class="audit-pdf-status" role="status" data-audit-pdf-status></p>
    </div>
  </div>
</section>
