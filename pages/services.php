<?php
$page  = 'services';
$title = t('svc.seo.title');
$desc  = t('svc.seo.desc');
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
  'mobile' => [
    'smartphone',
    'Une application mobile iOS, Android ou cross-plateforme fluide dans la poche',
    'Développement d’application mobile iOS et Android cross-plateforme publiée sur les stores',
    'Vos clients veulent réserver, commander ou suivre leurs dossiers sur smartphone en un geste, ou vos équipes terrain travaillent dans des zones sans réseau où un simple site web ne suffit plus.',
    ['Socle unique cross-plateforme (Flutter / React Native) ou natif Swift / Kotlin', 'Notifications push ciblées, biométrie, caméra/QR code, GPS et paiement mobile', 'Mode hors-ligne chiffré avec synchronisation automatique dès retour du réseau', 'API sécurisée, back-office web et publication App Store & Google Play accompagnée'],
    ['Application client de réservation, fidélité, click & collect ou suivi en temps réel', 'Outil mobile terrain (interventions, chantiers, audits, livraisons) fonctionnant hors connexion', 'Lancement d’un produit SaaS mobile (MVP iOS & Android) à budget maîtrisé'],
  ],
  'data' => [
    'database',
    'Analyse, intégration et ingénierie des données (BI, ETL & Data Science)',
    'Plateforme d’ingénierie des données, pipelines ETL, Business Intelligence et Data Science',
    'Vos chiffres clés sont dispersés entre votre CRM, votre facturation, votre boutique et des dizaines de fichiers Excel retraités manuellement : consolider votre marge ou anticiper vos stocks prend des heures.',
    ['Pipelines d’intégration automatisés (ETL / API) connectés à tous vos logiciels', 'Entrepôt de données centralisé (Data Warehouse SQL/Cloud), propre et conforme RGPD', 'Tableaux de bord décisionnels (BI) en temps réel avec alertes d’anomalies', 'Modèles de Data Science & Machine Learning (prévision des ventes/stocks, scoring, churn)'],
    ['Direction & DAF souhaitant piloter marge, trésorerie et acquisition commerciale en direct', 'E-commerce, négoce ou logistique unifiant stocks, commandes, ERP et transporteurs', 'Entreprise exploitant son historique pour prédire la demande ou scorer ses opportunités'],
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
  'web'    => 'Création de sites internet',
  'app'    => 'Applications web sur mesure',
  'mobile' => 'Applications mobiles iOS & Android',
  'data'   => 'Data Science & Ingénierie des données',
  'ai'     => 'Chatbots IA et automatisation',
  'maint'  => 'Services DevOps et maintenance',
];
$others = [
  'shop' => ['cart', 'Ouvrez votre propre canal e-commerce avec catalogue structuré, paiement sécurisé, gestion des livraisons et suivi autonome des commandes.'],
  'ux'   => ['user', 'Clarifiez vos parcours utilisateurs et validez votre futur site ou logiciel sur prototype cliquable avant d’investir dans le code.'],
];
$needs = [
  ['Être visible sur Google et recevoir des demandes de devis',   'web'],
  ['Vendre mes produits en ligne avec paiement sécurisé',         'shop'],
  ['Lancer mon application mobile sur iPhone (iOS) et Android',   'mobile'],
  ['Remplacer mes tableurs par un logiciel métier adapté',       'app'],
  ['Unifier mes données (ETL/BI) et anticiper mes ventes',        'data'],
  ['Qualifier mes prospects 24h/24 et automatiser mes tâches',   'ai'],
  ['Valider mes écrans sur maquette cliquable avant de coder',   'ux'],
  ['Sécuriser, sauvegarder et faire évoluer mon site web',       'maint'],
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
  <p class="sv-kicker" data-r><?= e(t('svc.kicker')) ?></p>
  <h1 class="post-h1" data-r style="--i:1"><?= e(t('svc.h1')) ?></h1>
  <p class="lead" data-r style="--i:2"><?= e(t('svc.lead')) ?></p>
  <div class="actions" data-r style="--i:3"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div>
</div></section>

<section class="band sv-over"><div class="wrap">
  <h2 data-r><?= e(t('svc.over.h2')) ?></h2>
  <div class="sv-grid sv-g3"><?php $i = 0; foreach ($det as $k => $d): if (!isset($services[$k], $slugs[$k])) continue; ?>
    <a class="sv-card" href="#<?= e($k) ?>" data-r style="--i:<?= $i++ % 3 ?>"><span class="sv-ic"><?= icon($d[0]) ?></span><h3><?= e($services[$k][0]) ?></h3><p><?= e($services[$k][1]) ?></p><span class="sv-more"><?= e(t('ck.detail_btn')) ?><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></a>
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
    <div class="actions" data-r>
      <a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a>
      <?php if ($k === 'mobile'): ?><a class="btn alt" href="/simulateur-mobile"><?= icon('smartphone') ?> Tester le simulateur mobile</a><?php endif; ?>
      <a class="btn alt" href="/<?= e($slugs[$k]) ?>">En savoir plus<span class="sr"> sur <?= e(mb_strtolower($labels[$k])) ?></span></a>
      <a class="btn alt" href="/tarifs#<?= e($k) ?>">Voir les tarifs<span class="sr"> : <?= e(mb_strtolower($labels[$k])) ?></span></a>
    </div>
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
  <h2 data-r><?= e(t('svc.need.h2')) ?></h2>
  <ul class="sv-needs"><?php foreach ($needs as $j => [$t, $k]): if (!isset($slugs[$k])) continue; ?>
    <li data-r style="--i:<?= $j % 3 ?>"><a href="/<?= e($slugs[$k]) ?>"><span><?= e($t) ?></span><b><?= e($services[$k][0]) ?></b><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></li>
  <?php endforeach; ?></ul>
  <p data-r><a href="/contact"><?= e(t('nav.cta')) ?></a></p>
</div></section>

<?php if (!empty($faq)): ?>
<section class="band"><div class="wrap"><h2 class="center" data-r><?= e(t('home.faq.h2')) ?></h2>
  <div class="faq" data-r><?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r><?= e(t('svc.cta.h2')) ?></h2><p class="lead" data-r style="--i:1"><?= e(t('svc.cta.lead')) ?></p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact"><?= e(t('nav.cta')) ?></a><a class="btn alt" href="/tarifs"><?= e(t('home.hero.cta2')) ?></a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
