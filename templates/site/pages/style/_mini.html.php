<?php
/**
 * Site miniature d'une carte. « follow » liste les réglages qui suivent les choix du visiteur.
 */
$follow = is_string($follow ?? null) ? $follow : '';
$isFixed = $follow === '';
$hasPhoto = (bool) ($hasPhoto ?? true);
$hasPhone = (bool) ($hasPhone ?? false);
$codes = $isFixed ? [$activity] : array_keys($activities);
?>
<span class="style-mini style-theme<?php if (!$hasPhoto): ?> style-mini--plain<?php endif; ?>" aria-hidden="true" data-style-mood="<?= $v->attr($mood) ?>" data-style-color="<?= $v->attr($color) ?>" data-style-character="<?= $v->attr($character) ?>" data-style-layout="<?= $v->attr($layout) ?>"<?php if (!$isFixed): ?> data-style-follow="<?= $v->attr($follow) ?>"<?php endif; ?>>
  <span class="style-mini-brand"><i></i><b<?php if (!$isFixed): ?> data-style-brand<?php endif; ?>><?= $v->typo($example['entreprise']) ?></b><?php if ($hasPhone): ?><span class="style-mini-phone"><?= $v->txt('configurateur.apercu.telephone') ?></span><?php endif; ?></span>
  <span class="style-mini-title"<?php if (!$isFixed): ?> data-style-text="slogan"<?php endif; ?>><?= $v->typo($example['slogan']) ?></span>
  <span class="style-mini-btn"<?php if (!$isFixed): ?> data-style-text="bouton"<?php endif; ?>><?= $v->typo($example['bouton']) ?></span>
  <?php if ($hasPhoto): ?>
  <span class="style-mini-photo"><?= $v->partial('site/pages/style/_photo', ['field' => 'image_principale', 'codes' => $codes, 'current' => $activity]) ?></span>
  <?php endif; ?>
</span>
