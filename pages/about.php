<?php $page='about'; $title='À propos de Prime Vision Solutions | Agence web pour PME'; $desc='Prime Vision Solutions conçoit sites web, applications web, chatbots IA et solutions de mise en ligne et de maintenance pour les TPE et PME. Découvrez notre approche.';
include TEMPLATES_PATH.'/header.php';

$val = [
  ['message','Écouter avant de construire','Nous commençons par comprendre votre activité, vos clients et vos contraintes, avant de proposer la moindre solution.'],
  ['layers','Avancer par étapes','Chaque étape est validée avec vous avant la suivante : vous voyez le projet prendre forme.'],
  ['tag','Rester transparent','Des prix de départ publiés, un périmètre écrit et un devis sans engagement.'],
  ['shield','Vous laisser la main','Le code, les contenus et les accès vous sont remis à la livraison.'],
];
$exp = [
  ['web','globe','Sites web','Des sites rapides, lisibles sur mobile et pensés pour déclencher des demandes de contact.',['Design sur mesure','Textes rédigés avec vous','Bases du référencement (SEO)']],
  ['app','bolt','Applications web','Des outils métiers à votre image pour remplacer tableurs et tâches manuelles.',['Comptes et droits d’accès','Tableaux de bord','Connexion à vos outils existants']],
  ['ai','spark','Chatbots IA et automatisation','Des assistants qui répondent aux questions fréquentes et des tâches répétitives qui s’automatisent.',['Prise de rendez-vous','Passage de relais à un humain','Liaison entre vos logiciels']],
  ['maint','shield','DevOps et maintenance','Une mise en ligne soignée, puis un suivi pour garder vos outils rapides, sûrs et à jour.',['Sauvegardes','Surveillance de disponibilité','Mises à jour de sécurité']],
];
$steps = [
  ['Écoute et analyse','Nous cadrons vos objectifs, vos contraintes et vos utilisateurs.'],
  ['Conception','Nous définissons le parcours, le design et le périmètre exact.'],
  ['Développement','Nous construisons par étapes, avec une démonstration régulière.'],
  ['Tests et ajustements','Nous vérifions, corrigeons et optimisons les performances.'],
  ['Mise en ligne et suivi','Nous publions, puis nous restons disponibles.'],
];
$minWeb = (int)($tarifs['web'][1][0][1] ?? 0);
?>
<link rel="stylesheet" href="/assets/css/about.css?v=<?= filemtime(PUBLIC_PATH.'/assets/css/about.css') ?>">

<section class="band dark center ab-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <p class="ab-kicker" data-r>À propos</p>
  <h1 class="post-h1" data-r style="--i:1">Prime Vision Solutions : un partenaire numérique pour les TPE et PME</h1>
  <p class="lead" data-r style="--i:2">Nous concevons des sites web, des applications, des chatbots IA et leur mise en ligne. Des outils simples, rapides et faciles à faire évoluer, avec un seul interlocuteur.</p>
  <div class="actions" data-r style="--i:3"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/services">Découvrir nos services</a></div>
  <ul class="ab-facts" data-r style="--i:4">
    <li><b><?= count($services) ?></b><span>services, du site à la maintenance</span></li>
    <li><b>1</b><span>interlocuteur, de l’idée à la mise en ligne</span></li>
    <li><b><?= $minWeb ? e(euro($minWeb)) : 'Prix' ?></b><span><?= $minWeb ? 'HT, prix de départ d’un site web' : 'de départ publiés' ?></span></li>
  </ul>
</div></section>

<section class="band"><div class="wrap ab-split">
  <div data-r>
    <p class="ab-eyebrow">Notre mission</p>
    <h2>Le numérique au service de votre activité</h2>
    <p>Prime Vision Solutions conçoit et développe des sites web, des boutiques en ligne, des applications sur mesure et des assistants IA pour les TPE et PME. Nous intervenons de la conception à la maintenance.</p>
    <p>Nous privilégions des outils simples, rapides à charger et faciles à faire évoluer, plutôt que des solutions complexes dont vous n’avez pas besoin. Notre travail s’arrête quand vos outils servent vraiment votre activité.</p>
    <div class="actions"><a class="btn alt" href="/realisations">Voir nos réalisations</a></div>
  </div>
  <div data-r style="--i:1"><?= photo('about','Suivi de projet sur un tableau partagé','ab-photo') ?></div>
</div></section>

<section class="band ab-vals"><div class="wrap">
  <p class="ab-eyebrow" data-r>Nos valeurs</p>
  <h2 data-r>Ce qui guide chacun de nos projets</h2>
  <div class="ab-grid ab-g4"><?php foreach ($val as $i => [$ic,$t,$d]): ?>
    <article class="ab-card" data-r style="--i:<?= $i % 4 ?>"><span class="ab-ic"><?= icon($ic) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
  <?php endforeach; ?></div>
</div></section>

<section class="band dark ab-exps" id="expertises"><div class="wrap">
  <p class="ab-eyebrow" data-r>Nos expertises</p>
  <h2 data-r>Quatre savoir-faire, un même niveau d’exigence</h2>
  <p class="lead" data-r style="--i:1">Choisissez ce dont vous avez besoin : nous nous occupons du reste.</p>
  <div class="ab-grid ab-g2"><?php foreach ($exp as $i => [$k,$ic,$t,$d,$pts]): if (!isset($slugs[$k])) continue; $from = $tarifs[$k][1][0][1] ?? null; ?>
    <a class="ab-card ab-exp" href="/<?= e($slugs[$k]) ?>" data-r style="--i:<?= $i % 2 ?>">
      <span class="ab-ic"><?= icon($ic) ?></span>
      <h3><?= e($t) ?></h3><p><?= e($d) ?></p>
      <ul class="checks"><?php foreach ($pts as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
      <span class="ab-foot"><?php if ($from): ?><span class="from">À partir de <?= e(euro((int)$from)) ?><?= e($tarifs[$k][0]) ?> HT</span><?php endif; ?><span class="ab-more">En savoir plus<span class="sr"> : <?= e($t) ?></span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></span>
    </a>
  <?php endforeach; ?></div>
</div></section>

<section class="band"><div class="wrap"><p class="scrub">Notre travail s’arrête quand vos outils servent vraiment votre activité.</p></div></section>

<section class="band dark" style="padding-top:0"><div class="wrap">
  <p class="ab-eyebrow" data-r>Notre approche</p>
  <h2 data-r>Cinq étapes, un point à chacune</h2>
  <ol class="steps"><?php foreach ($steps as $i => [$t,$d]): ?><li data-n="<?= $i + 1 ?>" data-r><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li><?php endforeach; ?></ol>
</div></section>

<section class="band"><div class="wrap ab-split ab-split-r">
  <div data-r>
    <p class="ab-eyebrow">Pour qui</p>
    <h2>Des entreprises qui veulent avancer simplement</h2>
    <ul class="checks">
      <li>Artisans, commerçants et professions libérales qui veulent être trouvés et contactés en ligne</li>
      <li>PME qui veulent remplacer des tableurs et des tâches manuelles par un outil adapté</li>
      <li>Entreprises qui veulent répondre plus vite à leurs clients grâce à l’automatisation et à l’IA</li>
    </ul>
  </div>
  <aside class="ab-promise" data-r style="--i:1" aria-label="Nos engagements">
    <h3>Nos engagements</h3>
    <ul class="checks">
      <li>Tarifs de départ publiés, hors taxes</li>
      <li>Devis écrit avant tout démarrage, sans engagement</li>
      <li>Code, contenus et accès remis à la livraison</li>
      <li>Disponibilité après la mise en ligne</li>
    </ul>
    <a class="btn" href="/tarifs">Voir les tarifs</a>
  </aside>
</div></section>
<?php /* À COMPLÉTER : présentation de l’équipe (noms, rôles, parcours), références clients. */ ?>

<section class="band" style="padding-top:0"><div class="wrap ab-legal" data-r>
  <h2>Informations légales</h2>
  <p>PRIME VISION SOLUTIONS, immatriculée sous le numéro SIRET 130 493 273 00010. Retrouvez l’ensemble des informations sur la page <a href="/mentions-legales">mentions légales</a>.</p>
</div></section>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Parlons de votre projet</h2><p class="lead" data-r style="--i:1">Décrivez votre besoin en quelques lignes : vous recevez une première analyse et un devis écrit, sans engagement.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>