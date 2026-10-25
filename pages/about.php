<?php
$page  = 'about';
$title = 'À propos de Prime Vision Solutions | Agence digitale à Paris';
$desc  = 'Prime Vision Solutions, agence digitale à Paris dédiée aux TPE et PME : sites internet, applications sur mesure, chatbots IA, automatisation et suivi DevOps.';
$extraCss = ['/assets/css/about.css'];
include TEMPLATES_PATH.'/header.php';

$val = [
  ['message', 'Écouter avant de construire', 'Nous commençons par comprendre votre métier, vos clients et vos contraintes opérationnelles avant de recommander une solution.'],
  ['layers',  'Avancer par étapes validées', 'Maquette, prototype, mise en ligne : chaque étape est validée avec vous avant d’engager la suivante.'],
  ['tag',     'Rester transparent',          'Des prix de départ hors taxes publiés, un périmètre écrit clairement et un devis gratuit sans engagement.'],
  ['shield',  'Vous laisser la maîtrise',    'Le code source, les contenus et l’ensemble des accès vous sont intégralement remis à la livraison.'],
];
$exp = [
  ['web',   'globe',  'Création de sites internet',      'Des sites vitrines rapides, pensés pour le mobile et le référencement naturel afin de générer des prises de contact.', ['Design sur mesure mobile-first', 'Rédaction accompagnée & SEO', 'Formulaire qualifié et statistiques']],
  ['shop',  'cart',   'Boutiques en ligne e-commerce',   'Un parcours d’achat rassurant, du catalogue produits jusqu’au paiement sécurisé et au suivi des expéditions.', ['Catalogue et fiches produits', 'Paiement en ligne sécurisé', 'Gestion autonome des commandes']],
  ['app',   'bolt',   'Applications web sur mesure',     'Des logiciels métiers et portails clients conçus pour remplacer tableurs dispersés et ressaisies manuelles.', ['Comptes et droits d’accès', 'Tableaux de bord métiers', 'Connexion API à vos logiciels']],
  ['ai',    'spark',  'Chatbots IA et automatisation',   'Des assistants virtuels encadrés pour qualifier vos demandes 24h/24 et automatiser vos tâches administratives.', ['Qualification de devis & RDV', 'Passage de relais à un humain', 'Automatisation entre logiciels']],
  ['ux',    'user',   'Design UX/UI et prototypage',     'Des parcours clairs validés sur maquette cliquable avant d’écrire la moindre ligne de code.', ['Audit ergonomique de l’existant', 'Prototypes interactifs mobile/PC', 'Design system documenté']],
  ['maint', 'shield', 'Services DevOps et maintenance',  'Déploiement maîtrisé, sauvegardes, surveillance continue et évolutions pour garder vos outils fiables.', ['Sauvegardes externalisées', 'Surveillance de disponibilité', 'Mises à jour de sécurité & suivi']],
];
$steps = [
  ['Écoute et analyse',     'Nous cadrons vos objectifs commerciaux, vos contraintes techniques et les besoins de vos utilisateurs.'],
  ['Conception UX/UI',      'Nous définissons l’arborescence, les maquettes et le périmètre fonctionnel précis avant de coder.'],
  ['Développement',         'Nous construisons par paliers avec des démonstrations régulières pour valider l’avancement.'],
  ['Tests et optimisation', 'Nous contrôlons affichage mobile, accessibilité, sécurité et performances Core Web Vitals.'],
  ['Mise en ligne et suivi','Nous assurons le déploiement, vous remettons vos accès et restons présents dans la durée.'],
];
$minWeb = (int)($tarifs['web'][1][0][1] ?? 0);
?>

<section class="band dark center ab-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <p class="ab-kicker" data-r>À propos</p>
  <h1 class="post-h1" data-r style="--i:1">Prime Vision Solutions : partenaire digital des TPE et PME en France</h1>
  <p class="lead" data-r style="--i:2">Basée à Paris, notre équipe conçoit des sites internet professionnels, des applications métiers, des chatbots IA et leur infrastructure de mise en ligne. Des outils fiables, rapides et évolutifs, avec un interlocuteur unique.</p>
  <div class="actions" data-r style="--i:3"><a class="btn" href="/contact">Parler de votre projet</a><a class="btn alt" href="/services">Découvrir nos services</a></div>
  <ul class="ab-facts" data-r style="--i:4">
    <li><b><?= count($services) ?></b><span>expertises complémentaires, du design à la maintenance</span></li>
    <li><b>1</b><span>interlocuteur dédié, du cadrage à la mise en ligne</span></li>
    <li><b><?= $minWeb ? e(euro($minWeb)) : 'Prix' ?></b><span><?= $minWeb ? 'HT, tarif de départ d’un site internet' : 'de départ publiés' ?></span></li>
  </ul>
</div></section>

<section class="band"><div class="wrap ab-split">
  <div data-r>
    <p class="ab-eyebrow">Notre mission</p>
    <h2>Mettre la technique au service de vos résultats métiers</h2>
    <p>Prime Vision Solutions accompagne les dirigeants de TPE, PME et structures indépendantes dans la création de sites vitrines, de boutiques e-commerce, d’applications web sur mesure, d’assistants IA et dans l’automatisation de leurs processus métiers, jusqu’au déploiement et à la maintenance.</p>
    <p>Nous privilégions des architectures propres, rapides à charger et simples à faire grandir plutôt que des usines à gaz coûteuses à maintenir. Notre mission réussit lorsque votre site vous apporte des contacts qualifiés et que vos outils vous font réellement gagner des heures chaque semaine.</p>
    <div class="actions"><a class="btn alt" href="/realisations">Découvrir nos réalisations</a><a class="btn alt" href="/tarifs">Voir nos tarifs</a></div>
  </div>
  <div data-r style="--i:1"><?= photo('about', 'Équipe Prime Vision Solutions suivant l’avancement d’un projet digital client', 'ab-photo') ?></div>
</div></section>

<section class="band ab-vals"><div class="wrap">
  <p class="ab-eyebrow" data-r>Nos valeurs</p>
  <h2 data-r>Ce qui guide chacun de nos accompagnements</h2>
  <div class="ab-grid ab-g4"><?php foreach ($val as $i => [$ic, $t, $d]): ?>
    <article class="ab-card" data-r style="--i:<?= $i % 4 ?>"><span class="ab-ic"><?= icon($ic) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
  <?php endforeach; ?></div>
</div></section>

<section class="band dark ab-exps" id="expertises"><div class="wrap">
  <p class="ab-eyebrow" data-r>Nos expertises</p>
  <h2 data-r>Six pôles de compétences pour couvrir tout votre cycle numérique</h2>
  <p class="lead" data-r style="--i:1">Activez une brique ciblée ou confiez-nous votre projet de bout en bout, avec la même exigence de clarté.</p>
  <div class="ab-grid ab-g2"><?php foreach ($exp as $i => [$k, $ic, $t, $d, $pts]): if (!isset($slugs[$k])) continue; $from = $tarifs[$k][1][0][1] ?? null; ?>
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
  <h2 data-r>Cinq étapes structurées, un point de validation à chacune</h2>
  <ol class="steps"><?php foreach ($steps as $i => [$t, $d]): ?><li data-n="<?= $i + 1 ?>" data-r><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li><?php endforeach; ?></ol>
</div></section>

<section class="band"><div class="wrap ab-split ab-split-r">
  <div data-r>
    <p class="ab-eyebrow">À qui nous nous adressons</p>
    <h2>Aux entreprises qui attendent du concret et de la réactivité</h2>
    <ul class="checks">
      <li>Artisans, commerçants, cabinets d’architectes, agences de rénovation et professions libérales voulant renforcer leur visibilité et recevoir des demandes qualifiées</li>
      <li>PME, bureaux d’études et sociétés de services souhaitant remplacer leurs tableurs par une application web métier sur mesure</li>
      <li>Dirigeants et équipes opérationnelles désirant automatiser leurs tâches administratives et répondre plus vite grâce à un assistant IA cadré</li>
    </ul>
  </div>
  <aside class="ab-promise" data-r style="--i:1" aria-label="Nos engagements">
    <h3>Nos engagements contractuels</h3>
    <ul class="checks">
      <li>Tarifs de départ publiés clairement hors taxes</li>
      <li>Devis écrit détaillé avant tout démarrage, sans engagement</li>
      <li>Code source, contenus et accès remis à la livraison</li>
      <li>Accompagnement technique et maintenance disponibles dans la durée</li>
    </ul>
    <a class="btn" href="/tarifs">Consulter nos tarifs</a>
  </aside>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap ab-legal" data-r>
  <h2>Informations légales et siège</h2>
  <p><strong>PRIME VISION SOLUTIONS</strong> — <?= e(ADDR_STREET.', '.ADDR_CITY) ?>, immatriculée sous le numéro SIRET 130 493 273 00010 (TVA FR53130493273). Consultez l’ensemble des informations officielles sur nos <a href="/mentions-legales">mentions légales</a>.</p>
</div></section>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r>Parlons de votre projet</h2><p class="lead" data-r style="--i:1">Décrivez votre besoin en quelques lignes : vous recevez une première analyse et un devis écrit, sans engagement.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
