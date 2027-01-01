<?php
/**
 * Gabarit HTML du PDF d'estimation budgétaire généré par Dompdf (toutes les valeurs sont échappées).
 */
$fontDirUrl = rtrim(str_replace('\\', '/', (string) ($fontDir ?? '')), '/');
$lines = is_array($lines ?? null) ? $lines : [];
$includedItems = is_array($includedItems ?? null) ? $includedItems : [];
$elementsLabel = (string) ($elementsLabel ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $v->e((string) ($headerTitle ?? '')) ?> : <?= $v->e((string) ($serviceLine ?? '')) ?></title>
  <style>
    @font-face { font-family: 'Outfit'; font-weight: 400; font-style: normal; src: url('<?= $v->attr($fontDirUrl . '/Outfit-Regular.ttf') ?>') format('truetype'); }
    @font-face { font-family: 'Outfit'; font-weight: 600; font-style: normal; src: url('<?= $v->attr($fontDirUrl . '/Outfit-SemiBold.ttf') ?>') format('truetype'); }
    @page { margin: 20mm 18mm; }
    body { font-family: 'Outfit', sans-serif; color: #061230; font-size: 10.5pt; line-height: 1.45; margin: 0; }
    b, strong { font-weight: 600; }
    .sheet { border: 1px solid #E1E7F2; border-radius: 18px; padding: 24px 26px; }
    .top { border-bottom: 1px solid #E1E7F2; padding-bottom: 10px; margin-bottom: 18px; width: 100%; border-collapse: collapse; }
    .top td { padding: 0; font-size: 10pt; }
    .top .date { text-align: right; color: #465069; }
    .service-title { font-size: 22pt; font-weight: 600; margin: 0 0 4px; letter-spacing: -0.02em; }
    .service-sub { font-size: 11pt; color: #465069; margin: 0 0 18px; }
    .range-box { background: #F7931E; color: #061230; border-radius: 18px 18px 18px 0; padding: 18px 22px; margin-bottom: 16px; page-break-inside: avoid; }
    .range-kicker { margin: 0; font-size: 10pt; }
    .range-main { margin: 2px 0; font-size: 24pt; line-height: 1.15; font-weight: 600; letter-spacing: -0.02em; }
    .range-main span { font-size: 14pt; font-weight: 400; }
    .range-note { margin: 0; font-size: 9.5pt; }
    .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; page-break-inside: avoid; }
    .meta-table td { padding: 7px 0; border-bottom: 1px solid #E1E7F2; font-size: 10pt; vertical-align: top; }
    .meta-table td.label { color: #465069; width: 35%; }
    .meta-table td.value { text-align: right; font-weight: 600; }
    .block-title { font-size: 13pt; font-weight: 600; margin: 18px 0 8px; }
    .detail-table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
    .detail-table thead th { font-size: 10.5pt; font-weight: 600; background: #E8EDF7; padding: 8px 12px; text-align: left; }
    .detail-table thead th:first-child { border-radius: 10px 0 0 0; }
    .detail-table thead th:last-child { border-radius: 0 10px 0 0; text-align: right; }
    .detail-table tbody td { padding: 8px 12px; border-bottom: 1px solid #E1E7F2; font-size: 10pt; }
    .detail-table tbody td.amount { text-align: right; font-weight: 600; white-space: nowrap; }
    .included-table { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
    .included-table td { padding: 5px 0; font-size: 10pt; color: #465069; }
    .included-table td.mark { width: 18px; color: #2F56A6; font-weight: 600; }
    .footer-note { margin-top: 22px; padding-top: 12px; border-top: 1px solid #C9D4EA; font-size: 9pt; color: #465069; page-break-inside: avoid; }
    .footer-note p { margin: 2px 0; }
    .footer-note b { color: #061230; font-weight: 600; }
  </style>
</head>
<body>
  <div class="sheet">
    <table class="top">
      <tr>
        <td><b><?= $v->e((string) ($headerTitle ?? '')) ?></b></td>
        <td class="date"><?= $v->e((string) ($dateLabel ?? '')) ?></td>
      </tr>
    </table>

    <p class="service-title"><?= $v->e((string) ($serviceLine ?? '')) ?></p>
    <?php if ($elementsLabel !== ''): ?>
    <p class="service-sub"><?= $v->e($elementsLabel) ?></p>
    <?php endif; ?>

    <div class="range-box">
      <p class="range-kicker"><?= $v->e((string) ($betweenLabel ?? '')) ?></p>
      <p class="range-main"><?= $v->e((string) ($htMin ?? '')) ?> <span><?= $v->e((string) ($andLabel ?? '')) ?></span> <?= $v->e((string) ($htMax ?? '')) ?></p>
      <p class="range-note"><?= $v->e((string) ($htLabel ?? '')) ?></p>
    </div>

    <table class="meta-table">
      <tr>
        <td class="label"><?= $v->e((string) ($ttcLabel ?? '')) ?></td>
        <td class="value"><?= $v->e((string) ($ttcMin ?? '')) ?> <?= $v->e((string) ($andLabel ?? '')) ?> <?= $v->e((string) ($ttcMax ?? '')) ?></td>
      </tr>
      <tr>
        <td class="label"><?= $v->e((string) ($delayTitle ?? '')) ?></td>
        <td class="value"><?= $v->e((string) ($delayLabel ?? '')) ?></td>
      </tr>
      <tr>
        <td class="label"><?= $v->e((string) ($planTitle ?? '')) ?></td>
        <td class="value"><?= $v->e((string) ($planLabel ?? '')) ?></td>
      </tr>
    </table>

    <p class="block-title"><?= $v->e((string) ($detailTitle ?? '')) ?></p>
    <table class="detail-table">
      <thead>
        <tr>
          <th><?= $v->e((string) ($detailTitle ?? '')) ?></th>
          <th><?= $v->e((string) ($htLabel ?? '')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lines as $line): ?>
        <tr>
          <td><?= $v->e((string) ($line['label'] ?? '')) ?></td>
          <td class="amount"><?= $v->e((string) ($line['amount'] ?? '')) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php if ($includedItems !== []): ?>
    <p class="block-title"><?= $v->e((string) ($includedTitle ?? '')) ?></p>
    <table class="included-table">
      <?php foreach ($includedItems as $item): ?>
      <tr>
        <td class="mark">&#10003;</td>
        <td><?= $v->e((string) $item) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>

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
  </div>
</body>
</html>
