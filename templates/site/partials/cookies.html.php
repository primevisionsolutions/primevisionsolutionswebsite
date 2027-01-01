<?php
/**
 * Information sur les cookies : affichée par le script tant que le visiteur ne l'a pas fermée.
 */
?>
<div class="site-cookies" role="region" aria-label="<?= $v->txt('commun.cookies.titre') ?>" data-module="cookie-notice" hidden>
  <p><?= $v->txt('commun.cookies.texte') ?> <a href="/confidentialite#cookies"><?= $v->txt('commun.cookies.lien') ?></a></p>
  <button type="button" class="site-btn site-btn--amber" data-cookie-close><?= $v->txt('commun.cookies.bouton') ?></button>
</div>
