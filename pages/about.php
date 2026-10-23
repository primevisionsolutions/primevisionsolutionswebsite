<?php $page='about'; $title='À propos de Prime Vision Solutions | Agence digitale pour PME'; $desc='Découvrez Prime Vision Solutions, notre approche du développement web, des applications métiers et de l’intelligence artificielle pour les entreprises.';
include TEMPLATES_PATH.'/header.php';
$val=[['message','Écouter avant de construire','Nous commençons par comprendre votre activité, vos clients et vos contraintes.'],['layers','Avancer par étapes','Chaque étape est validée avec vous avant la suivante.'],['shield','Rester transparent','Des prix annoncés, un périmètre écrit et aucune mauvaise surprise.']]; ?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 data-r>Prime Vision Solutions : un partenaire numérique pour les TPE et PME</h1><p class="lead" data-r style="--i:1">Pas un prestataire de plus. Nous aidons les TPE et PME à se doter d’outils simples, rapides et faciles à faire évoluer.</p></div></section>
<section class="band"><div class="wrap">
  <?= photo('about','Suivi de projet sur un tableau partagé','banner') ?>
  <p class="scrub" style="margin-top:3rem">Notre travail s’arrête quand vos outils servent vraiment votre activité.</p>
</div></section>
<section class="band" style="padding-top:0"><div class="wrap"><h2 data-r>Ce qui nous guide</h2>
  <div class="feats"><?php foreach ($val as $i=>[$ic,$t,$d]): ?><div class="feat" data-r style="--i:<?= $i ?>"><div class="ic"><?= icon($ic) ?></div><h3><?= $t ?></h3><p><?= $d ?></p></div><?php endforeach; ?></div>
  <?php /* À COMPLÉTER : présentation de l’équipe (noms, rôles, parcours), références clients. */ ?>
</div></section>
<section class="band" style="padding-top:0"><div class="wrap prose">
  <h2 data-r>Ce que nous faisons</h2>
  <p data-r>Prime Vision Solutions conçoit et développe des sites web, des boutiques en ligne, des applications sur mesure et des assistants IA pour les TPE et PME. Nous intervenons de la conception à la maintenance, avec un interlocuteur unique.</p>
  <p data-r>Nous privilégions des outils simples, rapides à charger et faciles à faire évoluer, plutôt que des solutions complexes dont vous n’avez pas besoin. Vous gardez la main : le code, les contenus et les accès vous sont remis.</p>
  <h2 data-r>Pour qui nous travaillons</h2>
  <ul class="checks" data-r><li>Artisans, commerçants et professions libérales qui veulent être trouvés et contactés en ligne</li><li>PME qui veulent remplacer des tableurs et des tâches manuelles par un outil adapté</li><li>Entreprises qui veulent répondre plus vite à leurs clients grâce à l’automatisation et à l’IA</li></ul>
  <h2 data-r>Nos services</h2>
  <p data-r><?php $n = count($services); $i = 0; foreach ($services as $k => $s): $i++; ?><a href="/<?= $slugs[$k] ?>"><?= mb_strtolower(mb_substr($s[0],0,1)).mb_substr($s[0],1) ?></a><?= $i < $n - 1 ? ', ' : ($i === $n - 1 ? ' et ' : '.') ?><?php endforeach; ?></p>
  <h2 data-r>Informations légales</h2>
  <p data-r>PRIME VISION SOLUTIONS, immatriculée sous le numéro SIRET 130 493 273 00010. Retrouvez l’ensemble des informations sur la page <a href="/mentions-legales">mentions légales</a>.</p>
</div></section>
<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Parlons de votre projet.</h2><div class="actions" data-r style="--i:1"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
