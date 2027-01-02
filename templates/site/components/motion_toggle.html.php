<?php
/**
 * Bouton de pause / reprise des animations du site.
 */
$extraClass = is_string($extraClass ?? null) ? ' ' . trim($extraClass) : '';
?>
<button type="button" class="site-motion-toggle<?= $v->attr($extraClass) ?>" data-motion-toggle aria-pressed="false" data-label-pause="<?= $v->txt('commun.entete.pause_label') ?>" data-label-resume="<?= $v->txt('commun.entete.resume_animations_label') ?>">
  <i aria-hidden="true"></i>
  <span><?= $v->txt('commun.entete.pause_label') ?></span>
</button>
