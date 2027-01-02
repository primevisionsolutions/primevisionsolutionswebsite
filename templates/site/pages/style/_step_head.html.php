<?php
/**
 * En-tête d'une question : numéro, titre et aide.
 */
$key = 'configurateur.questions.' . $code;
?>
<div class="style-step-head">
  <p><?= $v->typo(strtr($numberLabel, ['{n}' => (string) $number, '{total}' => '6'])) ?></p>
  <h2 class="site-title" tabindex="-1"><?= $v->txt($key . '_titre') ?></h2>
  <p><?= $v->txt($key . '_aide') ?></p>
</div>
