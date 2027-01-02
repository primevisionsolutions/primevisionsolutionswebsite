<?php
/**
 * Section interactive « Touchez un mois, il s'explique » : graphique des douze mois, juin rendu par le serveur.
 */
$contentPage = is_string($contentPage ?? null) ? $contentPage : 'service-data';
$raw = static fn (string $key) => html_entity_decode($v->txt($contentPage . '.mois.' . $key), ENT_QUOTES, 'UTF-8');
$number = static fn (string $key) => (float) str_replace(',', '.', $raw($key));
$decSep = $v->site_locale() === 'en' ? '.' : ',';
$format = static fn (float $value) => number_format($value, 1, $decSep, '');
$fill = static fn (string $key, string $value) => str_replace('{n}', $value, $raw($key));
$title = $raw('titre');

$months = [];
for ($m = 1; $m <= 12; $m++) {
    $sales = [$number('mois_' . $m . '_vente_1'), $number('mois_' . $m . '_vente_2'), $number('mois_' . $m . '_vente_3')];
    $months[$m] = [
        'sales' => $sales,
        'total' => array_sum($sales),
        'previous' => $number('mois_' . $m . '_precedent'),
    ];
}

$current = 6;
$currentTotal = $months[$current]['total'];
$currentPrevious = $months[$current]['previous'];
$change = $currentPrevious > 0.0 ? ($currentTotal / $currentPrevious - 1) * 100 : 0.0;
$changeText = $fill($change < 0 ? 'format_baisse' : 'format_hausse', $format(abs($change)));
?>
<section class="data-months">
  <div class="site-wrap">
    <div class="service-head-grid">
      <?= $v->partial('site/components/animated_title', [
          'tag' => 'h2',
          'class' => 'site-title site-h2 service-title-720',
          'text' => $title,
      ]) ?>
      <p class="service-muted"><?= $v->txt($contentPage . '.mois.introduction') ?></p>
    </div>
    <div class="data-months-stage" data-module="month-chart"
      data-amount="<?= $v->attr($raw('format_montant')) ?>"
      data-change-up="<?= $v->attr($raw('format_hausse')) ?>"
      data-change-down="<?= $v->attr($raw('format_baisse')) ?>">
      <svg class="site-watermark data-wm-months" data-p="mi" viewBox="106.35 110.45 299.3 291.1" aria-hidden="true"><path d="M106.35 212.95Q106.35 202.49 108.43 192.32Q110.47 182.38 114.42 173.04Q118.29 163.88 123.87 155.62Q129.39 147.45 136.37 140.47Q143.35 133.49 151.52 127.97Q159.78 122.39 168.94 118.52Q178.28 114.57 188.22 112.53Q198.39 110.45 208.85 110.45Q219.31 110.45 229.48 112.53Q239.42 114.57 248.76 118.52Q257.92 122.39 266.18 127.97Q274.35 133.49 281.33 140.47Q288.31 147.45 293.83 155.62Q299.41 163.88 303.28 173.04Q307.23 182.38 309.27 192.32Q311.35 202.49 311.35 212.95Q311.35 223.41 309.27 233.58Q307.23 243.52 303.28 252.86Q299.41 262.02 293.83 270.28Q288.31 278.45 281.33 285.43Q274.35 292.41 266.18 297.93Q257.92 303.51 248.76 307.38Q239.42 311.33 229.48 313.37Q219.31 315.45 208.85 315.45Q198.39 315.45 188.22 313.37Q178.28 311.33 168.94 307.38Q163.09 304.91 157.6 301.73V401.55H106.35ZM157.6 212.95Q157.6 218.22 158.64 223.31Q159.65 228.25 161.62 232.89Q163.55 237.46 166.34 241.59Q169.11 245.68 172.61 249.19Q176.12 252.69 180.21 255.46Q184.34 258.25 188.91 260.18Q193.55 262.15 198.49 263.16Q203.58 264.2 208.85 264.2Q214.12 264.2 219.21 263.16Q224.15 262.15 228.79 260.18Q233.36 258.25 237.49 255.46Q241.58 252.69 245.09 249.19Q248.59 245.68 251.36 241.59Q254.15 237.46 256.08 232.89Q258.05 228.25 259.06 223.31Q260.1 218.22 260.1 212.95Q260.1 207.68 259.06 202.59Q258.05 197.65 256.08 193.01Q254.15 188.44 251.36 184.31Q248.59 180.22 245.09 176.71Q241.58 173.21 237.49 170.44Q233.36 167.65 228.79 165.72Q224.15 163.75 219.21 162.74Q214.12 161.7 208.85 161.7Q203.58 161.7 198.49 162.74Q193.55 163.75 188.91 165.72Q184.34 167.65 180.21 170.44Q176.12 173.21 172.61 176.71Q169.11 180.22 166.34 184.31Q163.55 188.44 161.62 193.01Q159.65 197.65 158.64 202.59Q157.6 207.68 157.6 212.95Z"/><path class="site-watermark-drop" d="M331.85 278.55C331.85 258.17 348.37 241.65 368.75 241.65C389.13 241.65 405.65 258.17 405.65 278.55C405.65 298.93 389.13 315.45 368.75 315.45H331.85V278.55Z"/></svg>
      <div class="data-chart">
        <p class="data-card-head"><b><?= $v->txt($contentPage . '.mois.graphique_titre') ?></b><span><?= $v->txt($contentPage . '.mois.graphique_unite') ?></span></p>
        <div class="data-chart-area">
          <div class="data-chart-axis" aria-hidden="true"><?php for ($a = 1; $a <= 4; $a++): ?><i><?= $v->txt($contentPage . '.mois.axe_' . $a) ?></i><?php endfor; ?></div>
          <div class="data-chart-columns">
            <?php foreach ($months as $m => $month): ?>
            <button type="button" class="data-month--<?= $v->attr((string) $m) ?><?php if ($m === $current): ?> is-on<?php endif; ?>" aria-pressed="<?= $v->attr($m === $current ? 'true' : 'false') ?>" aria-label="<?= $v->attr(str_replace(['{mois}', '{n}'], [$raw('mois_' . $m . '_nom'), $format($month['total'])], $raw('format_mois'))) ?>" data-month data-name="<?= $v->attr($raw('mois_' . $m . '_nom')) ?>" data-sales="<?= $v->attr(implode(' ', $month['sales'])) ?>" data-previous="<?= $v->attr((string) $month['previous']) ?>" data-text="<?= $v->attr($raw('mois_' . $m . '_texte')) ?>"><span class="data-column"><i></i><u></u></span><em><?= $v->txt($contentPage . '.mois.mois_' . $m . '_initiale') ?><s><?= $v->txt($contentPage . '.mois.mois_' . $m . '_fin') ?></s></em></button>
            <?php endforeach; ?>
          </div>
        </div>
        <p class="data-chart-legend"><span><i></i><?= $v->txt($contentPage . '.mois.legende_annee') ?></span><span><u></u><?= $v->txt($contentPage . '.mois.legende_precedente') ?></span></p>
      </div>
      <div class="data-explain" aria-live="polite" data-month-panel>
        <p class="data-explain-month" data-month-name><?= $v->txt($contentPage . '.mois.mois_' . $current . '_nom') ?></p>
        <p class="data-explain-total"><b data-month-total><?= $v->typo($fill('format_montant', $format($currentTotal))) ?></b><span data-month-change><?= $v->typo($changeText) ?></span></p>
        <ul>
          <?php foreach ($months[$current]['sales'] as $s => $sale): ?>
          <li><p><span><?= $v->txt($contentPage . '.mois.ville_' . ($s + 1)) ?></span><b data-month-sale><?= $v->typo($fill('format_montant', $format($sale))) ?></b></p><i><u data-month-bar></u></i></li>
          <?php endforeach; ?>
        </ul>
        <p class="data-explain-text"><b class="service-drop"></b><span data-month-text><?= $v->txt($contentPage . '.mois.mois_' . $current . '_texte') ?></span></p>
      </div>
    </div>
  </div>
</section>
