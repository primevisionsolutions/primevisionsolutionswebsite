<?php // Bandeau d'information sur les cookies strictement nécessaires (aucun traceur d'audience ni publicitaire). ?>
<div class="ck" id="ck" role="dialog" aria-labelledby="ck-title" aria-describedby="ck-desc" hidden>
  <div class="ck-in">
    <h2 class="ck-title" id="ck-title"><?= e(t('ck.title', 'Information sur les cookies')) ?></h2>
    <p class="ck-desc" id="ck-desc"><?= e(t('ck.desc', 'Ce site dépose uniquement des cookies techniques strictement nécessaires à son fonctionnement et à la sécurité de ses formulaires. Aucun cookie de mesure d’audience ni traceur publicitaire n’est utilisé.')) ?> <a href="/confidentialite#cookies"><?= e(t('ck.more', 'En savoir plus')) ?></a></p>

    <div class="ck-prefs" id="ck-prefs" hidden>
      <div class="ck-row">
        <div>
          <strong><?= e(t('ck.nec_title', 'Cookies techniques nécessaires')) ?></strong>
          <p><?= e(t('ck.nec_desc', 'Indispensables au fonctionnement du site, à la protection des formulaires (PHPSESSID), au choix de langue et à la mémorisation de la fermeture de ce message (pv_consent).')) ?></p>
        </div>
        <span class="ck-always"><?= e(t('ck.always', 'Toujours actifs')) ?></span>
      </div>
    </div>

    <div class="ck-btns">
      <button type="button" class="btn" data-ck="close"><?= e(t('ck.ok_btn', 'J’ai compris')) ?></button>
      <button type="button" class="btn alt" data-ck="custom" id="ck-custom" aria-expanded="false" aria-controls="ck-prefs" data-show="<?= e(t('ck.detail_btn', 'Voir le détail')) ?>" data-hide="<?= e(t('ck.hide_btn', 'Masquer le détail')) ?>"><?= e(t('ck.detail_btn', 'Voir le détail')) ?></button>
    </div>
  </div>
</div>
