<?php
/**
 * Gabarit HTML du PDF d'estimation budgétaire généré par Dompdf (toutes les valeurs sont échappées).
 */
$fontDirUrl = rtrim(str_replace('\\', '/', (string) ($fontDir ?? '')), '/');
$imgDirUrl = dirname($fontDirUrl) . '/img';
$lines = is_array($lines ?? null) ? $lines : [];
$includedItems = is_array($includedItems ?? null) ? $includedItems : [];
$sheetTitle = (string) ($headerTitle ?? '');
$sheetDate = (string) ($dateLabel ?? '');
?>
<!DOCTYPE html>
<html lang="<?= $v->attr((string) ($lang ?? 'fr')) ?>">
<head>
  <meta charset="utf-8">
  <title><?= $v->e($sheetTitle) ?> : <?= $v->e((string) ($serviceLine ?? '')) ?></title>
</head>
<body>
  <?php include __DIR__ . '/_cadre.php'; ?>
  <style>
    .price { margin-top: 5mm; background: #F7931E; border-radius: 9mm 9mm 9mm 0; padding: 6mm 8mm; }
    .price .k { font-size: 10pt; }
    .price .v { font-size: 30pt; line-height: 1.1; font-weight: 600; letter-spacing: -0.02em; margin: 1mm 0; }
    .price .v span { font-size: 14pt; font-weight: 400; }
    .tiles { margin-top: 3mm; border-collapse: separate; border-spacing: 2.5mm 0; width: 103%; margin-left: -2.5mm; }
    .tiles td { width: 33%; background: #E8EDF7; border-radius: 5mm 5mm 5mm 0; padding: 3.5mm 4mm; }
    .tiles .k { font-size: 8.8pt; color: #465069; }
    .tiles .v { font-size: 11.5pt; font-weight: 600; margin-top: 0.5mm; }
    .detail { margin-top: 7mm; }
    .detail th { border-bottom: 1.5px solid #061230; padding: 0 0 2mm; font-size: 9.5pt; }
    .detail td { border-bottom: 1px solid #E8EDF7; padding: 2.6mm 0; }
    .detail .amount { text-align: right; font-weight: 600; white-space: nowrap; }
    .detail tr { page-break-inside: avoid; }
    .inc { background: #FFEFD9; border-radius: 6mm 6mm 6mm 0; padding: 4mm 6mm; margin-top: 6mm; page-break-inside: avoid; }
    .inc b { display: block; font-size: 11.5pt; margin-bottom: 1.5mm; }
    .inc td { width: 50%; padding: 1mm 0; }
    .dot { display: inline-block; width: 2.2mm; height: 2.2mm; background: #F7931E; border-radius: 1.1mm 1.1mm 1.1mm 0; margin-right: 2mm; }
  </style>

  <h1><?= $v->e((string) ($serviceLine ?? '')) ?></h1>
  <?php if ((string) ($elementsLabel ?? '') !== ''): ?>
  <p class="sub"><?= $v->e((string) $elementsLabel) ?></p>
  <?php endif; ?>

  <div class="price">
    <p class="k"><?= $v->e((string) ($betweenLabel ?? '')) ?></p>
    <p class="v"><?= $v->e((string) ($htMin ?? '')) ?> <span><?= $v->e((string) ($andLabel ?? '')) ?></span> <?= $v->e((string) ($htMax ?? '')) ?></p>
    <p class="k"><?= $v->e((string) ($htLabel ?? '')) ?></p>
  </div>

  <table class="tiles">
    <tr>
      <td><p class="k"><?= $v->e((string) ($ttcLabel ?? '')) ?></p><p class="v"><?= $v->e((string) ($ttcMin ?? '')) ?> <?= $v->e((string) ($toLabel ?? '')) ?> <?= $v->e((string) ($ttcMax ?? '')) ?></p></td>
      <td><p class="k"><?= $v->e((string) ($delayTitle ?? '')) ?></p><p class="v"><?= $v->e((string) ($delayLabel ?? '')) ?></p></td>
      <td><p class="k"><?= $v->e((string) ($planTitle ?? '')) ?></p><p class="v"><?= $v->e((string) ($planLabel ?? '')) ?></p></td>
    </tr>
  </table>

  <table class="detail">
    <thead><tr><th><?= $v->e((string) ($detailTitle ?? '')) ?></th><th class="amount"><?= $v->e((string) ($htLabel ?? '')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($lines as $line): ?>
      <tr><td><?= $v->e((string) ($line['label'] ?? '')) ?></td><td class="amount"><?= $v->e((string) ($line['amount'] ?? '')) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($includedItems !== []): ?>
  <div class="inc">
    <b><?= $v->e((string) ($includedTitle ?? '')) ?></b>
    <table>
      <?php foreach (array_chunk($includedItems, 2) as $pair): ?>
      <tr>
        <?php foreach ($pair as $item): ?>
        <td><span class="dot"></span><?= $v->e((string) $item) ?></td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php endif; ?>

  <p class="note"><?= $v->e((string) ($closingNote ?? '')) ?></p>
</body>
</html>
