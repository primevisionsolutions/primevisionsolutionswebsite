<?php
$page  = 'services';
$title = 'Services digitaux : sites web, applications, IA et DevOps | Prime Vision';
$desc  = 'Découvrez nos services digitaux pour TPE et PME : création de site internet, boutique en ligne, application métier sur mesure, chatbot IA, UX/UI et DevOps.';
$extraCss = ['/assets/css/services.css'];

$det = [
  'web' => [
    'globe',
    'Un site internet professionnel qui vous apporte des demandes de contact',
    'Création d’un site internet professionnel adapté aux mobiles pour TPE et PME',
    'Votre site actuel est daté, lent, peu lisible sur smartphone — ou vous n’en avez pas encore : vos futurs clients peinent à vous trouver sur Google et hésitent à vous contacter.',
    ['Design sur mesure pensé d’abord pour le mobile', 'Textes rédigés avec vous, orientés vers les attentes de vos clients', 'Socle SEO complet (structure sémantique, balises, vitesse, plan du site)', 'Formulaire de contact qualifié et statistiques de fréquentation'],
    ['Artisan, commerçant ou cabinet libéral souhaitant être trouvé et contacté facilement', 'Cabinet d’architecte, bureau d’études ou agence de rénovation valorisant ses réalisations', 'PME dont le site vitrine vieillissant nécessite une refonte rapide et propre'],
  ],
  'app' => [
    'bolt',
    'Une application web sur mesure qui remplace tableurs et ressaisies',
    'Interface d’application web métier et tableau de bord sur mesure',
    'Vos dossiers, chiffrages, chantiers ou plannings sont éparpillés entre tableurs et e-mails : les informations sont ressaisies, les versions divergent et le suivi global fait perdre un temps précieux.',
    ['Un logiciel métier calqué sur vos processus réels', 'Comptes sécurisés et gestion des rôles par profil utilisateur', 'Tableaux de bord clairs pour piloter vos indicateurs en direct', 'Connexions API avec vos outils existants pour supprimer la double saisie'],
    ['Suivi de dossiers, d’études techniques ou de chantiers avec historique complet', 'Portail client sécurisé pour partager documents, devis et avancement', 'Outil interne centralisant demandes commerciales et opérations'],
  ],
  'ai' => [
    'spark',
    'Un chatbot IA et des automatisations métiers qui libèrent du temps',
    'Assistant conversationnel IA et automatisation de flux métiers',
    'Vos équipes répondent chaque jour aux mêmes questions récurrentes et recopient manuellement des informations entre formulaires, boîtes mail et logiciels internes.',
    ['Réponses instantanées 24h/24 basées uniquement sur vos contenus validés', 'Qualification des demandes de devis et prise de rendez-vous sur votre site', 'Passage de relais fluide à un collaborateur humain dès que le sujet l’exige', 'Automatisation des tâches administratives entre vos applications avec alertes'],
    ['Entreprise de services ou agence sollicitée en continu sur ses prestations, délais et tarifs', 'Activité fonctionnant sur rendez-vous souhaitant qualifier ses contacts hors horaires d’ouverture', 'PME voulant synchroniser site web, CRM, messagerie et facturation sans ressaisie'],
  ],
  'maint' => [
    'shield',
    'Déploiement DevOps, sécurité et maintenance continue de vos outils',
    'Supervision technique, sauvegardes et maintenance de site web',
    'Un site ou une application laissé sans surveillance s’expose vite aux failles de sécurité, aux ralentissements, aux pannes silencieuses de formulaire ou aux pertes de données.',
    ['Mises à jour régulières de sécurité et d’environnement', 'Sauvegardes automatisées avec procédure de restauration vérifiée', 'Surveillance de disponibilité continue et déploiements maîtrisés (DevOps)', 'Heures de modifications mensuelles selon le forfait, sans durée minimale imposée'],
    ['Reprise en maintenance d’un site créé par nous ou par un autre prestataire', 'TPE ou PME sans équipe technique interne souhaitant une tranquillité complète', 'Entreprise faisant évoluer régulièrement ses pages et fonctionnalités à budget maîtrisé'],
  ],
];
$labels = [
  'web'   => 'Création de sites internet',
  'app'   => 'Applications web sur mesure',
  'ai'    => 'Chatbots IA et automatisation',
  'maint' => 'Services DevOps et maintenance',
];
$others = [
  'shop' => ['cart', 'Ouvrez votre propre canal e-commerce avec catalogue structuré, paiement sécurisé, gestion des livraisons et suivi autonome des commandes.'],
  'ux'   => ['user', 'Clarifiez vos parcours utilisateurs et validez votre futur site ou logiciel sur prototype cliquable avant d’investir dans le code.'],
];
$needs = [
  ['Être visible sur Google et recevoir des demandes de devis', 'web'],
  ['Vendre mes produits en ligne avec paiement sécurisé',       'shop'],
  ['Remplacer mes tableurs par un logiciel métier adapté',     'app'],
  ['Qualifier mes prospects 24h/24 et automatiser mes tâches', 'ai'],
  ['Valider mes écrans sur maquette cliquable avant de coder', 'ux'],
  ['Sécuriser, sauvegarder et faire évoluer mon site web',     'maint'],
];

$siteUrl = 'https://primevisionsolutions.fr';
$li = [];
$n = 0;
foreach ($services as $k => $s) {
  if (isset($slugs[$k])) {
    $li[] = ['@type' => 'ListItem', 'position' => ++$n, 'url' => $siteUrl.'/'.$slugs[$k], 'name' => $s[0]];
  }
}
$extraSchemas = [
  ['@type' => 'ItemList', '@id' => $siteUrl.'/services#list', 'name' => 'Services digitaux Prime Vision Solutions', 'itemListElement' => $li],
];
if (!empty($faq)) {
  $extraSchemas[] = [
    '@type'      => 'FAQPage',
    '@id'        => $siteUrl.'/services#faq',
    'mainEntity' => array_map(
      static fn(array $qa): array => [
        '@type'          => 'Question',
        'name'           => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
      ],
      $faq
    ),
  ];
}
include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center sv-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <p class="sv-kicker" data-r>Nos services</p>
  <h1 class="post-h1" data-r style="--i:1">Services digitaux pour entreprises : sites web, applications, IA et DevOps</h1>
  <p class="lead" data-r style="--i:2">Un interlocuteur unique, des prix de départ publiés et un devis écrit sans engagement. Du site vitrine professionnel à l’automatisation de vos processus métiers.</p>
  <div class="actions" data-r style="--i:3"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Comparer nos tarifs</a></div>
</div></section>

<section class="band sv-over"><div class="wrap">
  <h2 data-r>Des solutions concrètes pour chaque enjeu numérique de votre PME</h2>
  <div class="sv-grid sv-g4"><?php $i = 0; foreach ($det as $k => $d): if (!isset($services[$k], $slugs[$k])) continue; ?>
    <a class="sv-card" href="#<?= e($k) ?>" data-r style="--i:<?= $i++ % 4 ?>"><span class="sv-ic"><?= icon($d[0]) ?></span><h3><?= e($labels[$k]) ?></h3><p><?= e($services[$k][1]) ?></p><span class="sv-more">Voir le détail<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></a>
  <?php endforeach; ?></div>
</div></section>

<?php $i = 0; foreach ($det as $k => [$ic, $h2, $imgAlt, $prob, $ben, $use]): if (!isset($services[$k], $slugs[$k])) continue; $dark = $i % 2 === 0; $rev = $i++ % 2 === 1; ?>
<section class="band svc sv-sec<?= $dark ? ' dark' : '' ?><?= $rev ? ' rev' : '' ?>" id="<?= e($k) ?>"><div class="wrap">
  <div>
    <p class="sv-eyebrow" data-r><?= e($labels[$k]) ?></p>
    <h2 data-r><a href="/<?= e($slugs[$k]) ?>"><?= e($h2) ?></a></h2>
    <p class="lead" data-r><?= e($services[$k][1]) ?></p>
    <h3 data-r>Le problème que nous résolvons</h3><p data-r><?= e($prob) ?></p>
    <h3 data-r>Ce que vous y gagnez</h3><ul class="checks" data-r><?php foreach ($ben as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
    <h3 data-r>Exemples de cas d’usage</h3><ul class="sv-uses" data-r><?php foreach ($use as $u): ?><li><?= e($u) ?></li><?php endforeach; ?></ul>
    <?php if ($k === 'ai'): ?><p class="sv-note" data-r>Garde-fou systématique : chaque assistant s’appuie exclusivement sur vos informations vérifiées et prévoit un transfert vers votre équipe humaine.</p><?php endif; ?>
    <div class="actions" data-r><a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a><a class="btn alt" href="/<?= e($slugs[$k]) ?>">En savoir plus<span class="sr"> sur <?= e(mb_strtolower($labels[$k])) ?></span></a><a class="btn alt" href="/tarifs#<?= e($k) ?>">Voir les tarifs<span class="sr"> : <?= e(mb_strtolower($labels[$k])) ?></span></a></div>
  </div>
  <div data-r style="--i:1"><?php if ($k === 'ai'): ?><div class="ph-wrap2"><?php include TEMPLATES_PATH.'/chat.php'; ?></div><?php else: ?><?= vis($k, 'illus', $imgAlt) ?><?php endif; ?></div>
</div></section>
<?php endforeach; ?>

<section class="band sv-more-s"><div class="wrap">
  <h2 data-r>Et aussi : création de boutique en ligne et design UX/UI</h2>
  <div class="sv-grid sv-g2"><?php $i = 0; foreach ($others as $k => [$ic, $t]): if (!isset($services[$k], $slugs[$k])) continue; ?>
    <article class="sv-card" id="<?= e($k) ?>" data-r style="--i:<?= $i++ ?>"><span class="sv-ic"><?= icon($ic) ?></span><h3><a href="/<?= e($slugs[$k]) ?>"><?= e($services[$k][0]) ?></a></h3><p><?= e($services[$k][1]) ?> <?= e($t) ?></p>
      <span class="sv-links"><a class="btn alt" href="/<?= e($slugs[$k]) ?>">En savoir plus<span class="sr"> sur <?= e(mb_strtolower($services[$k][0])) ?></span></a><a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a><a class="btn alt" href="/tarifs#<?= e($k) ?>">Voir les tarifs<span class="sr"> : <?= e(mb_strtolower($services[$k][0])) ?></span></a></span></article>
  <?php endforeach; ?></div>
</div></section>

<section class="band dark sv-need"><div class="wrap">
  <h2 data-r>Quel service digital choisir selon votre priorité ?</h2>
  <ul class="sv-needs"><?php foreach ($needs as $j => [$t, $k]): if (!isset($slugs[$k])) continue; ?>
    <li data-r style="--i:<?= $j % 3 ?>"><a href="/<?= e($slugs[$k]) ?>"><span><?= e($t) ?></span><b><?= e($services[$k][0]) ?></b><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></li>
  <?php endforeach; ?></ul>
  <p data-r>Vous hésitez entre deux approches ? <a href="/contact">Décrivez-nous votre contexte</a> : nous vous orientons honnêtement vers l’offre la plus pertinente.</p>
</div></section>

<?php if (!empty($faq)): ?>
<section class="band"><div class="wrap"><h2 class="center" data-r>Questions fréquentes</h2>
  <div class="faq" data-r><?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r>Un besoin précis ?</h2><p class="lead" data-r style="--i:1">Indiquez-nous votre projet : vous recevez une première analyse et un devis écrit, sans engagement.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
