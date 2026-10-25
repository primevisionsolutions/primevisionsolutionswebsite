<?php
$page  = 'legal';
$title = 'Mentions légales | Prime Vision Solutions';
$desc  = 'Consultez les mentions légales de Prime Vision Solutions : éditeur du site (SIRET, TVA, siège social à Paris), hébergement IONOS et conditions d’utilisation.';
include TEMPLATES_PATH.'/header.php';
?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
  <div class="wrap" style="position:relative">
    <p class="rz-kicker" data-r style="justify-content:center">Informations juridiques</p>
    <h1 class="post-h1" data-r style="--i:1">Mentions légales</h1>
    <p class="lead" data-r style="--i:2">Informations relatives à l’éditeur, à l’hébergement et à l’utilisation du site primevisionsolutions.fr.</p>
    <p class="post-meta center-meta" data-r style="--i:3"><span>Dernière mise à jour : <time datetime="2026-10-20">20 octobre 2026</time></span></p>
  </div>
</section>

<section class="band" style="padding-top:clamp(2.5rem,5vw,4rem)">
  <div class="wrap prose" style="max-width:820px">
    <nav class="crumbs" aria-label="Fil d’Ariane" style="max-width:none"><a href="/">Accueil</a> <span aria-hidden="true">/</span> <span aria-current="page">Mentions légales</span></nav>
    <article>
      <section>
        <h2>1. Éditeur du site</h2>
        <p>Le site <strong>primevisionsolutions.fr</strong> est exploité par <strong>PRIME VISION SOLUTIONS</strong>.</p>
        <dl>
          <?php /* À COMPLÉTER puis décommenter : <dt>Forme juridique</dt><dd>SAS, SARL, auto-entrepreneur… (capital si société)</dd> */ ?>
          <dt>Siège social</dt><dd><?= e(ADDR_STREET.', '.ADDR_CITY) ?></dd>
          <dt>SIRET</dt><dd>13049327300010</dd>
          <dt>Numéro de TVA intracommunautaire</dt><dd>FR53130493273</dd>
          <dt>Contact</dt><dd><a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a></dd>
        </dl>
      </section>
      <section>
        <h2>2. Hébergement</h2>
        <p>Le site est hébergé par <strong>IONOS SARL</strong>, 7 place de la Gare, 57200 Sarreguemines, France.</p>
        <p>Téléphone : <a href="tel:+33970808911">09 70 80 89 11</a> · Site : <a href="https://www.ionos.fr/" target="_blank" rel="noopener noreferrer">www.ionos.fr</a></p>
      </section>
      <section>
        <h2>3. Propriété intellectuelle</h2>
        <p>Les contenus du site (textes, illustrations, éléments graphiques, logos et éléments techniques) sont protégés par les règles applicables à la propriété intellectuelle. Toute reproduction ou exploitation non autorisée des éléments protégés est interdite, sauf exceptions prévues par la loi ou autorisation des titulaires des droits.</p>
      </section>
      <section>
        <h2>4. Informations et responsabilité</h2>
        <p>PRIME VISION SOLUTIONS s’efforce de fournir des informations exactes et à jour. Ces informations sont données à titre indicatif et peuvent évoluer. Le site peut être temporairement indisponible, notamment pour maintenance. Aucune disposition de cette page n’exclut une responsabilité qui ne peut légalement être exclue.</p>
      </section>
      <section>
        <h2>5. Liens externes</h2>
        <p>Des liens peuvent renvoyer vers des sites tiers, dont les contenus et pratiques relèvent de leurs propres éditeurs.</p>
      </section>
      <section>
        <h2>6. Données personnelles et cookies</h2>
        <p>Pour comprendre les traitements de données personnelles réalisés dans le cadre du site et vos droits, consultez notre <a href="/confidentialite">politique de confidentialité</a>.</p>
      </section>
      <section>
        <h2>7. Droit applicable</h2>
        <p>Les présentes mentions légales sont régies par le droit français, sous réserve des dispositions impératives applicables.</p>
      </section>
      <section>
        <h2>8. Contact</h2>
        <p>Pour toute question : <a href="mailto:<?= e(MAIL) ?>"><?= e(MAIL) ?></a>.</p>
      </section>
    </article><?php /* Avant publication : vérifiez et complétez les informations d'immatriculation, le représentant légal et les coordonnées obligatoires de l'éditeur. */ ?>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
