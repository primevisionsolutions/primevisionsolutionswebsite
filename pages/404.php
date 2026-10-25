<?php
http_response_code(404);
$page    = '404';
$noindex = true;
$title   = 'Page introuvable (404) | Prime Vision Solutions';
$desc    = 'La page demandée n’existe pas ou a changé d’adresse. Accédez directement à nos services, tarifs, réalisations ou au formulaire de contact.';
include TEMPLATES_PATH.'/header.php';
?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
  <div class="wrap" style="position:relative">
    <p class="rz-kicker" data-r style="justify-content:center">Erreur 404</p>
    <h1 class="post-h1" data-r style="--i:1">Cette page est introuvable</h1>
    <p class="lead" data-r style="--i:2">Le lien suivi est peut-être ancien ou incomplet. Poursuivez votre visite vers nos pages principales :</p>
    <div class="actions" data-r style="--i:3">
      <a class="btn" href="/">Retour à l’accueil</a>
      <a class="btn alt" href="/services">Nos services</a>
      <a class="btn alt" href="/tarifs">Nos tarifs</a>
      <a class="btn alt" href="/realisations">Réalisations</a>
      <a class="btn alt" href="/contact">Demander un devis</a>
    </div>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
