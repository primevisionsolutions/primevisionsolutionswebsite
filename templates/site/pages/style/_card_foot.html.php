<?php
/**
 * Bas d'une carte de réponse : nom, détail et état « Choisir » ou « Choisi ».
 */
$detail = is_string($detail ?? null) ? $detail : '';
$isAddition = (bool) ($isAddition ?? false);
?>
<span class="style-card-foot">
  <span class="style-card-name"><b><?= $v->typo($name) ?></b><?php if ($detail !== ''): ?><span><?= $v->typo($detail) ?></span><?php endif; ?></span>
  <span class="style-card-state">
    <span class="style-state-off"><?= $v->txt($isAddition ? 'configurateur.questions.ajouter' : 'configurateur.questions.choisir') ?></span>
    <span class="style-state-on"><i><svg aria-hidden="true" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 8.5l3.2 3.2L13 5"/></svg></i><?= $v->txt($isAddition ? 'configurateur.questions.ajoute' : 'configurateur.questions.choisi') ?></span>
  </span>
</span>
