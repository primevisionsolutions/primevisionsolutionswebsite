<?php
/**
 * Bas d'une question : retour, choix automatique ou passage au résultat.
 */
$hasBack = (bool) ($hasBack ?? true);
$isLast = (bool) ($isLast ?? false);
?>
<div class="style-nav">
  <?php if ($hasBack): ?>
  <button type="button" class="site-link" data-style-back><span class="site-link-underline"><?= $v->txt('configurateur.questions.precedente') ?></span></button>
  <?php endif; ?>
  <?php if ($isLast): ?>
  <span class="style-nav-result" data-style-go="6">
    <?= $v->partial('site/components/button', ['label' => html_entity_decode($v->txt('configurateur.questions.voir'), ENT_QUOTES, 'UTF-8')]) ?>
  </span>
  <?php else: ?>
  <button type="button" class="site-link" data-style-random><span class="site-link-underline"><?= $v->txt('configurateur.questions.hasard') ?></span></button>
  <?php endif; ?>
</div>
