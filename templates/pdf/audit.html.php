<?php
/**
 * Gabarit HTML du rapport PDF d'audit généré par Dompdf (toutes les données sont échappées).
 */
$report = $report ?? null;
$fontDirUrl = rtrim(str_replace('\\', '/', (string) ($fontDir ?? '')), '/');
$imgDirUrl = dirname($fontDirUrl) . '/img';
$grouped = is_array($grouped ?? null) ? $grouped : [];
$priorities = is_array($priorities ?? null) ? $priorities : [];
$sheetTitle = (string) ($titleSheet ?? '');
$sheetDate = (string) ($dateLabel ?? '');
?>
<!DOCTYPE html>
<html lang="<?= $v->attr((string) ($lang ?? 'fr')) ?>">
<head>
  <meta charset="utf-8">
  <title><?= $v->e($sheetTitle) ?> : <?= $v->e($report->host) ?></title>
</head>
<body>
  <?php include __DIR__ . '/_cadre.php'; ?>
  <style>
    .summary { margin-top: 6mm; background: #E8EDF7; border-radius: 9mm 9mm 9mm 0; padding: 7mm; }
    .score { width: 42mm; height: 30mm; padding-top: 12mm; background: #F7931E; border-radius: 21mm 21mm 21mm 0; text-align: center; }
    .score .n { font-size: 40pt; line-height: 1; font-weight: 600; }
    .score .s { font-size: 10pt; }
    .bars td { padding: 1.9mm 0; vertical-align: middle; }
    .bars .lbl { width: 30mm; }
    .bars .val { width: 14mm; text-align: right; font-weight: 600; }
    .track { height: 3mm; background: #FFFFFF; border-radius: 1.5mm; }
    .fill { height: 3mm; background: #2F56A6; border-radius: 1.5mm; }
    .fill.low { background: #F7931E; }
    .prio td { border-bottom: 1px solid #E8EDF7; padding: 3.5mm 0; vertical-align: middle; font-size: 11pt; }
    .prio .rank { width: 13mm; }
    .rank div { width: 8mm; height: 6.4mm; padding-top: 1.6mm; line-height: 1; text-align: center; background: #061230; color: #FFFFFF; border-radius: 4mm 4mm 4mm 0; font-weight: 600; font-size: 10pt; }
    .prio .gain { width: 18mm; text-align: right; font-size: 14pt; font-weight: 600; color: #2F56A6; }
    .points { page-break-before: always; }
    .points h2 { margin-top: 0; font-size: 17pt; }
    .domain { margin-bottom: 5mm; }
    .domain th { background: #061230; color: #FFFFFF; padding: 2mm 4mm; font-size: 11pt; vertical-align: middle; }
    .domain th.total { text-align: right; color: #FFA62B; }
    .domain td { border-bottom: 1px solid #E8EDF7; padding: 1.9mm 0; font-size: 9.5pt; }
    .domain tr { page-break-inside: avoid; }
    .domain .mark { width: 7mm; padding-left: 1mm; }
    .dot { width: 2.6mm; height: 2.6mm; margin-top: 1.2mm; background: #2F56A6; border-radius: 1.3mm 1.3mm 1.3mm 0; }
    .dot.low { background: #F7931E; }
    .domain .name em { display: block; font-style: normal; color: #465069; font-size: 8.5pt; }
    .domain .meas { width: 45mm; text-align: right; color: #465069; padding-right: 4mm; }
    .domain .pts { width: 13mm; text-align: right; font-weight: 600; }
  </style>

  <h1><?= $v->e($report->host) ?></h1>
  <div class="summary">
    <table>
      <tr>
        <td style="width: 52mm; vertical-align: middle;">
          <div class="score"><p class="n"><?= $v->e((string) $report->score) ?></p><p class="s"><?= $v->e((string) ($outOfLabel ?? '')) ?></p></div>
        </td>
        <td style="vertical-align: middle;">
          <table class="bars">
            <?php foreach ($report->domains as $domain): ?>
              <?php $pct = $domain['max'] > 0 ? (int) round(($domain['points'] / $domain['max']) * 100) : 0; ?>
            <tr>
              <td class="lbl"><?= $v->e($domain['label']) ?></td>
              <td><div class="track"><div class="fill<?= $v->attr($pct < 60 ? ' low' : '') ?>" style="width: <?= $v->attr((string) $pct) ?>%"></div></div></td>
              <td class="val"><?= $v->e($domain['points'] . '/' . $domain['max']) ?></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </td>
      </tr>
    </table>
  </div>

  <h2><?= $v->e((string) ($prioritiesTitle ?? '')) ?></h2>
  <?php if ($priorities === []): ?>
    <p class="sub"><?= $v->e((string) ($noUrgentLabel ?? '')) ?></p>
  <?php else: ?>
    <table class="prio">
      <?php foreach ($priorities as $index => $priority): ?>
      <tr>
        <td class="rank"><div><?= $v->e((string) ($index + 1)) ?></div></td>
        <td><?= $v->e($priority['label']) ?></td>
        <td class="gain">+<?= $v->e((string) $priority['gain']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <div class="points">
    <h2><?= $v->e((string) ($pointsTitle ?? '')) ?></h2>
    <?php foreach ($grouped as $domain): ?>
    <table class="domain">
      <thead>
        <tr>
          <th colspan="3"><?= $v->e($domain['label']) ?></th>
          <th class="total"><?= $v->e($domain['points'] . '/' . $domain['max']) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($domain['checks'] as $check): ?>
        <tr>
          <td class="mark"><div class="dot<?= $v->attr($check['points'] < $check['max'] ? ' low' : '') ?>"></div></td>
          <td class="name"><b><?= $v->e($check['name']) ?></b><?php if ($check['advice'] !== ''): ?><em><?= $v->e($check['advice']) ?></em><?php endif; ?></td>
          <td class="meas"><?= $v->e($check['value']) ?></td>
          <td class="pts"><?= $v->e($check['points'] . '/' . $check['max']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endforeach; ?>
    <p class="note"><?= $v->e((string) ($closingNote ?? '')) ?></p>
  </div>
</body>
</html>
