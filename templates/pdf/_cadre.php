<?php
/**
 * Cadre commun des PDF : polices, bandeau marine et pied de page répété sur chaque page.
 * Attend $fontDirUrl, $sheetTitle et $sheetDate.
 */
$address = trim((string) ($street ?? '') . ', ' . (string) ($city ?? ''), ', ');
$contacts = array_filter([$address, (string) ($phone ?? ''), (string) ($email ?? '')]);
?>
<style>
  @font-face { font-family: 'Outfit'; font-weight: 400; font-style: normal; src: url('<?= $v->attr($fontDirUrl . '/Outfit-Regular.ttf') ?>') format('truetype'); }
  @font-face { font-family: 'Outfit'; font-weight: 600; font-style: normal; src: url('<?= $v->attr($fontDirUrl . '/Outfit-SemiBold.ttf') ?>') format('truetype'); }
  @page { margin: 36mm 16mm 24mm; }
  body { font-family: 'Outfit', sans-serif; color: #061230; font-size: 10pt; line-height: 1.35; margin: 0; }
  p, h1, h2 { margin: 0; }
  b, strong, h1, h2, th { font-weight: 600; }
  table { width: 100%; border-collapse: collapse; }
  td, th { padding: 0; vertical-align: top; text-align: left; }
  .band { position: fixed; top: -36mm; left: -16mm; width: 210mm; height: 27mm; background: #061230; color: #FFFFFF; }
  .band img { position: absolute; left: 16mm; top: 7mm; height: 13mm; }
  .band div { position: absolute; right: 16mm; top: 8mm; text-align: right; }
  .band .t { font-size: 13pt; font-weight: 600; }
  .band .d { font-size: 9.5pt; color: #FFA62B; }
  .foot { position: fixed; bottom: -17mm; left: 0; width: 100%; height: 12mm; border-top: 1px solid #E8EDF7; padding-top: 3mm; font-size: 8.5pt; color: #465069; }
  .foot b { color: #061230; }
  .foot .num { position: absolute; right: 0; top: 2mm; width: 7mm; height: 5.8mm; padding-top: 1.2mm; line-height: 1; text-align: center; background: #F7931E; color: #061230; border-radius: 3.5mm 3.5mm 3.5mm 0; font-weight: 600; }
  .foot .num:after { content: counter(page); }
  h1 { font-size: 23pt; line-height: 1.15; letter-spacing: -0.02em; }
  h2 { font-size: 13pt; margin: 7mm 0 2.5mm; page-break-after: avoid; }
  .sub { color: #465069; font-size: 11pt; margin-top: 1mm; }
  .note { margin-top: 5mm; font-size: 8.8pt; color: #465069; page-break-inside: avoid; }
</style>
<div class="band">
  <img src="<?= $v->attr($imgDirUrl . '/logo.png') ?>" alt="">
  <div><p class="t"><?= $v->e((string) $sheetTitle) ?></p><p class="d"><?= $v->e((string) $sheetDate) ?></p></div>
</div>
<div class="foot">
  <p><b><?= $v->e((string) ($brandName ?? '')) ?></b></p>
  <p><?= $v->e(implode('  ·  ', $contacts)) ?></p>
  <div class="num"></div>
</div>
