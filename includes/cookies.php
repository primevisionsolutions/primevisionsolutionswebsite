<?php // Bandeau de consentement aux cookies. Affiché par assets/js/consent.js tant qu'aucun choix n'est enregistré. ?>
<div class="ck" id="ck" role="dialog" aria-labelledby="ck-title" aria-describedby="ck-desc" hidden>
  <div class="ck-in">
    <h2 class="ck-title" id="ck-title">Vos choix concernant les cookies</h2>
    <p class="ck-desc" id="ck-desc">Nous utilisons des cookies strictement nécessaires au fonctionnement du site. Avec votre accord, nous pourrions aussi en utiliser pour mesurer l’audience et améliorer le site. Vous pouvez changer d’avis à tout moment. <a href="/confidentialite#cookies">En savoir plus</a></p>

    <div class="ck-prefs" id="ck-prefs" hidden>
      <div class="ck-row">
        <div><strong>Cookies nécessaires</strong><p>Indispensables au fonctionnement du site (par exemple la sécurité du formulaire de contact). Ils ne peuvent pas être désactivés.</p></div>
        <span class="ck-always">Toujours actifs</span>
      </div>
      <div class="ck-row">
        <div><strong id="ck-an-l">Mesure d’audience</strong><p>Nous aident à comprendre quelles pages sont consultées, de façon statistique, pour améliorer le site.</p></div>
        <label class="ck-sw"><input type="checkbox" id="ck-an" aria-labelledby="ck-an-l"><span aria-hidden="true"></span></label>
      </div>
    </div>

    <div class="ck-btns">
      <button type="button" class="btn" data-ck="refuse">Tout refuser</button>
      <button type="button" class="btn" data-ck="accept">Tout accepter</button>
      <button type="button" class="btn alt" data-ck="custom" id="ck-custom" aria-expanded="false" aria-controls="ck-prefs">Personnaliser</button>
      <button type="button" class="btn" data-ck="save" id="ck-save" hidden>Enregistrer mes choix</button>
    </div>
  </div>
</div>
