<?php
/**
 * Gabarit HTML du rapport PDF d'audit généré par Dompdf (toutes les données sont échappées).
 */
$report = $report ?? null;
$fontDirUrl = rtrim(str_replace('\\', '/', (string) ($fontDir ?? '')), '/');
$grouped = is_array($grouped ?? null) ? $grouped : [];
$priorities = is_array($priorities ?? null) ? $priorities : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $v->e((string) ($titleSheet ?? '')) ?> : <?= $v->e($report->host) ?></title>
  <style>
    @font-face { font-family: 'Outfit'; font-weight: 400; font-style: normal; src: url('<?= $v->attr($fontDirUrl . '/Outfit-Regular.ttf') ?>') format('truetype'); }
    @font-face { font-family: 'Outfit'; font-weight: 600; font-style: normal; src: url('<?= $v->attr($fontDirUrl . '/Outfit-SemiBold.ttf') ?>') format('truetype'); }
    @page { margin: 20mm 18mm; }
    body { font-family: 'Outfit', sans-serif; color: #061230; font-size: 10.5pt; line-height: 1.45; margin: 0; }
    b, strong { font-weight: 600; }
    .sheet { border: 1px solid #E1E7F2; border-radius: 18px 18px 0 0; padding: 24px 26px; }
    .top { border-bottom: 1px solid #E1E7F2; padding-bottom: 10px; margin-bottom: 18px; width: 100%; border-collapse: collapse; }
    .top td { padding: 0; font-size: 10pt; }
    .top .date { text-align: right; color: #465069; }
    .host { font-size: 22pt; font-weight: 600; margin: 0 0 18px; letter-spacing: -0.02em; }
    .score-grid { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
    .score-cell { width: 112px; vertical-align: middle; padding-right: 20px; }
    .drop { width: 104px; height: 104px; background: #F7931E; border-radius: 52px 52px 52px 0; text-align: center; padding-top: 22px; box-sizing: border-box; }
    .drop-num { font-size: 32pt; line-height: 32pt; font-weight: 400; display: block; color: #061230; }
    .drop-sub { font-size: 9pt; color: #061230; display: block; margin-top: 2px; }
    .bars { width: 100%; border-collapse: collapse; }
    .bars td { padding: 4px 0; vertical-align: middle; font-size: 9.5pt; }
    .bars .lbl { width: 78px; color: #061230; }
    .bars .track-cell { padding: 0 10px; }
    .track { width: 100%; height: 6px; background: #E1E7F2; border-radius: 4px; overflow: hidden; }
    .fill { height: 6px; background: #2F56A6; border-radius: 4px; }
    .bars .val { width: 42px; text-align: right; font-weight: 600; white-space: nowrap; }
    .prio-title { font-size: 13pt; font-weight: 600; margin: 18px 0 8px; }
    .prio-table { width: 100%; border-collapse: collapse; }
    .prio-table td { padding: 9px 0; border-top: 1px solid #E1E7F2; font-size: 10.5pt; }
    .prio-table .gain { text-align: right; color: #2F56A6; font-weight: 600; width: 48px; }
    .empty { color: #465069; font-size: 10pt; margin: 6px 0 0; }
    .page-break { page-break-before: always; }
    .h2 { font-size: 18pt; font-weight: 600; margin: 0 0 14px; }
    .domain-table { width: 100%; border-collapse: collapse; margin: 14px 0 6px; page-break-inside: avoid; }
    .domain-thead th { font-size: 12pt; font-weight: 600; background: #E8EDF7; padding: 7px 12px; text-align: left; }
    .domain-thead th:first-child { border-radius: 10px 0 0 0; }
    .domain-thead th:last-child { border-radius: 0 10px 0 0; }
    .domain-thead th.pts-head { text-align: right; color: #2F56A6; white-space: nowrap; width: 16%; }
    .domain-table tbody tr { page-break-inside: avoid; }
    .domain-table tbody td { padding: 7px 4px; border-bottom: 1px solid #E1E7F2; vertical-align: top; font-size: 9.5pt; }
    .domain-table .name { width: 52%; }
    .domain-table .name b { display: block; font-weight: 600; color: #061230; }
    .domain-table .name em { display: block; font-style: normal; color: #465069; font-size: 8.8pt; margin-top: 2px; }
    .domain-table .meas { width: 32%; text-align: right; color: #061230; padding-right: 10px; }
    .domain-table .pts { width: 16%; text-align: right; font-weight: 600; white-space: nowrap; }
    .footer-note { margin-top: 22px; padding-top: 12px; border-top: 1px solid #C9D4EA; font-size: 9pt; color: #465069; page-break-inside: avoid; }
    .footer-note p { margin: 2px 0; }
    .footer-note b { color: #061230; font-weight: 600; }
  </style>
</head>
<body>
  <div class="sheet">
    <table class="top">
      <tr>
        <td><b><?= $v->e((string) ($titleSheet ?? '')) ?></b></td>
        <td class="date"><?= $v->e((string) ($dateLabel ?? '')) ?></td>
      </tr>
    </table>
    <p class="host"><?= $v->e($report->host) ?></p>
    <table class="score-grid">
      <tr>
        <td class="score-cell">
          <div class="drop">
            <span class="drop-num"><?= $v->e((string) $report->score) ?></span>
            <span class="drop-sub"><?= $v->e((string) ($outOfLabel ?? '')) ?></span>
          </div>
        </td>
        <td>
          <table class="bars">
            <?php foreach ($report->domains as $domain): ?>
              <?php $pct = $domain['max'] > 0 ? (int) round(($domain['points'] / $domain['max']) * 100) : 0; ?>
            <tr>
              <td class="lbl"><?= $v->e($domain['label']) ?></td>
              <td class="track-cell">
                <div class="track"><div class="fill" style="width: <?= $v->attr((string) $pct) ?>%"></div></div>
              </td>
              <td class="val"><?= $v->e($domain['points'] . '/' . $domain['max']) ?></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </td>
      </tr>
    </table>
    <p class="prio-title"><?= $v->e((string) ($prioritiesTitle ?? '')) ?></p>
    <?php if ($priorities === []): ?>
      <p class="empty"><?= $v->e((string) ($noUrgentLabel ?? '')) ?></p>
    <?php else: ?>
      <table class="prio-table">
        <?php foreach ($priorities as $priority): ?>
        <tr>
          <td><?= $v->e($priority['label']) ?></td>
          <td class="gain">+<?= $v->e((string) $priority['gain']) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <div class="page-break"></div>
  <h2 class="h2"><?= $v->e((string) ($pointsTitle ?? '')) ?></h2>
  <?php foreach ($grouped as $domain): ?>
    <table class="domain-table">
      <thead class="domain-thead">
        <tr>
          <th colspan="2"><?= $v->e($domain['label']) ?></th>
          <th class="pts-head"><?= $v->e($domain['points'] . '/' . $domain['max']) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($domain['checks'] as $check): ?>
        <tr>
          <td class="name">
            <b><?= $v->e($check['name']) ?></b>
            <?php if ($check['advice'] !== ''): ?>
            <em><?= $v->e($check['advice']) ?></em>
            <?php endif; ?>
          </td>
          <td class="meas"><?= $v->e($check['value']) ?></td>
          <td class="pts"><?= $v->e($check['points'] . '/' . $check['max']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endforeach; ?>

  <div class="footer-note">
    <p><?= $v->e((string) ($closingNote ?? '')) ?></p>
    <p><b><?= $v->e((string) ($brandName ?? '')) ?></b></p>
    <?php if (($street ?? '') !== '' || ($city ?? '') !== ''): ?>
    <p><?= $v->e(trim((string) ($street ?? '') . ', ' . (string) ($city ?? ''), ', ')) ?></p>
    <?php endif; ?>
    <?php if (($phone ?? '') !== ''): ?>
    <p><?= $v->e((string) $phone) ?></p>
    <?php endif; ?>
    <?php if (($email ?? '') !== ''): ?>
    <p><?= $v->e((string) $email) ?></p>
    <?php endif; ?>
  </div>
</body>
</html>
