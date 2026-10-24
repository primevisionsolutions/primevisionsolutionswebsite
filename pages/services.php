<?php $page='services'; $title='Services web, applications, chatbots IA et DevOps | Prime Vision'; $desc='Création de sites web, applications web sur mesure, chatbots IA, DevOps et maintenance pour TPE et PME : problèmes résolus, bénéfices et cas d’usage.';

// Contenu éditorial des quatre expertises. Les noms, descriptions, prix et URL viennent du catalogue ($services, $tarifs, $slugs).
$det = [
 'web' => ['globe','Un site qui vous apporte des demandes de contact',
   'Votre site est ancien, lent, difficile à lire sur téléphone, ou vous n’en avez pas encore : vos clients ne vous trouvent pas ou ne savent pas comment vous joindre.',
   ['Un design pensé d’abord pour le mobile','Des textes rédigés avec vous, qui parlent de vos clients','Les bases du référencement (titres, structure, vitesse, plan du site)','Un formulaire de contact et des statistiques de visites'],
   ['Un artisan ou un commerçant qui veut être trouvé et contacté en ligne','Une profession libérale qui présente ses services et rassure','Une PME dont le site vieillissant doit être refait']],
 'app' => ['bolt','Un outil métier qui remplace tableurs et ressaisies',
   'Vos dossiers, devis ou plannings vivent dans des tableurs et des e-mails : les informations sont recopiées, les versions diffèrent et personne ne voit l’état d’un dossier d’un coup d’œil.',
   ['Un outil qui suit votre façon de travailler','Des comptes et des droits d’accès : chacun voit ce qui le concerne','Des tableaux de bord pour vos chiffres clés','Une connexion à vos outils existants pour éviter les doubles saisies'],
   ['Un suivi de dossiers ou de chantiers avec statuts et historique','Un espace client pour consulter ses documents','Un tableau de bord qui réunit vos indicateurs']],
 'ai' => ['spark','Des réponses à vos clients, des tâches qui s’automatisent',
   'Vous répondez toujours aux mêmes questions par e-mail ou par téléphone, et vous recopiez des données d’un logiciel à l’autre : du temps perdu qui pourrait servir à vos clients.',
   ['Des réponses aux questions fréquentes à toute heure','Une prise de rendez-vous et des demandes de devis recueillies','Un passage de relais à un humain quand le sujet sort du cadre','Des logiciels reliés entre eux, avec suivi et alertes'],
   ['Un commerce ou un service qui fonctionne sur rendez-vous','Une entreprise sollicitée sur ses horaires, tarifs et délais','Une équipe qui recopie des données d’un outil à l’autre']],
 'maint' => ['shield','Une mise en ligne soignée, puis un site suivi et sauvegardé',
   'Un site qui n’est pas entretenu vieillit vite : failles de sécurité, pages lentes, formulaire en panne sans que personne ne s’en aperçoive, données perdues en cas d’incident.',
   ['Des mises à jour de sécurité régulières','Des sauvegardes pour pouvoir restaurer le site','Une surveillance : nous sommes alertés si le site ne répond plus','Des heures de modification selon le forfait, sans durée minimale imposée'],
   ['Un site créé par nous ou par un autre prestataire','Une structure sans compétence technique en interne','Un professionnel qui veut des modifications régulières à coût maîtrisé']],
];
$labels = ['web'=>'Création de sites web','app'=>'Applications web sur mesure','ai'=>'Chatbots IA et automatisation','maint'=>'DevOps et maintenance'];
$others = ['shop'=>['cart','Vous vendez déjà en boutique ou sur les marchés et vous voulez votre propre vitrine en ligne.'], 'ux'=>['user','Votre interface est confuse, ou vous voulez voir votre projet sur maquette avant de le développer.']];
$needs = [['Être trouvé et contacté en ligne','web'],['Vendre mes produits en ligne','shop'],['Remplacer mes tableurs par un outil','app'],['Répondre plus vite à mes clients','ai'],['Clarifier mes écrans avant de développer','ux'],['Garder mon site à jour et sauvegardé','maint']];

$siteUrl = 'https://primevisionsolutions.fr'; $li = []; $n = 0;
foreach ($services as $k => $s) if (isset($slugs[$k])) $li[] = ['@type'=>'ListItem','position'=>++$n,'url'=>$siteUrl.'/'.$slugs[$k],'name'=>$s[0]];
$extraSchema = ['@type'=>'ItemList','@id'=>$siteUrl.'/services#list','name'=>'Services Prime Vision Solutions','itemListElement'=>$li];
include TEMPLATES_PATH.'/header.php'; ?>
<link rel="stylesheet" href="/assets/css/services.css?v=<?= filemtime(PUBLIC_PATH.'/assets/css/services.css') ?>">

<section class="band dark center sv-hero"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative">
  <p class="sv-kicker" data-r>Nos services</p>
  <h1 class="post-h1" data-r style="--i:1">Sites web, applications, chatbots IA et DevOps pour TPE et PME</h1>
  <p class="lead" data-r style="--i:2">Un seul interlocuteur, des tarifs transparents et un devis écrit sans engagement. Choisissez ce dont vous avez besoin : nous nous occupons du reste.</p>
  <div class="actions" data-r style="--i:3"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div>
</div></section>

<section class="band sv-over"><div class="wrap">
  <h2 data-r>Quatre expertises pour faire travailler le numérique pour vous</h2>
  <div class="sv-grid sv-g4"><?php $i = 0; foreach ($det as $k => $d): if (!isset($services[$k], $slugs[$k])) continue; ?>
    <a class="sv-card" href="#<?= e($k) ?>" data-r style="--i:<?= $i++ % 4 ?>"><span class="sv-ic"><?= icon($d[0]) ?></span><h3><?= e($labels[$k]) ?></h3><p><?= e($services[$k][1]) ?></p><span class="sv-more">Voir le détail<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></a>
  <?php endforeach; ?></div>
</div></section>

<?php $i = 0; foreach ($det as $k => [$ic,$h2,$prob,$ben,$use]): if (!isset($services[$k], $slugs[$k])) continue; $dark = $i % 2 === 0; $rev = $i++ % 2 === 1; ?>
<section class="band svc sv-sec<?= $dark ? ' dark' : '' ?><?= $rev ? ' rev' : '' ?>" id="<?= e($k) ?>"><div class="wrap">
  <div>
    <p class="sv-eyebrow" data-r><?= e($labels[$k]) ?></p>
    <h2 data-r><a href="/<?= e($slugs[$k]) ?>"><?= e($h2) ?></a></h2>
    <p class="lead" data-r><?= e($services[$k][1]) ?></p>
    <h3 data-r>Le problème que nous résolvons</h3><p data-r><?= e($prob) ?></p>
    <h3 data-r>Ce que vous y gagnez</h3><ul class="checks" data-r><?php foreach ($ben as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
    <h3 data-r>Cas d’usage</h3><ul class="sv-uses" data-r><?php foreach ($use as $u): ?><li><?= e($u) ?></li><?php endforeach; ?></ul>
    <?php if ($k === 'ai'): ?><p class="sv-note" data-r>Un chatbot peut se tromper : nous le limitons à vos informations et prévoyons toujours un relais vers un humain.</p><?php endif; ?>
    <div class="actions" data-r><a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a><a class="btn alt" href="/<?= e($slugs[$k]) ?>">En savoir plus<span class="sr"> sur <?= e(mb_strtolower($labels[$k])) ?></span></a><a class="btn alt" href="/tarifs#<?= e($k) ?>">Voir les tarifs<span class="sr"> : <?= e(mb_strtolower($labels[$k])) ?></span></a></div>
  </div>
  <div data-r style="--i:1"><?php if ($k === 'ai'): ?><div class="ph-wrap2"><?php include TEMPLATES_PATH.'/chat.php'; ?></div><?php else: ?><?= vis($k,'illus') ?><?php endif; ?></div>
</div></section>
<?php endforeach; ?>

<section class="band sv-more-s"><div class="wrap">
  <h2 data-r>Et aussi : boutiques en ligne et design d’interface</h2>
  <div class="sv-grid sv-g2"><?php $i = 0; foreach ($others as $k => [$ic,$t]): if (!isset($services[$k], $slugs[$k])) continue; ?>
    <article class="sv-card" id="<?= e($k) ?>" data-r style="--i:<?= $i++ ?>"><span class="sv-ic"><?= icon($ic) ?></span><h3><a href="/<?= e($slugs[$k]) ?>"><?= e($services[$k][0]) ?></a></h3><p><?= e($services[$k][1]) ?> <?= e($t) ?></p>
      <span class="sv-links"><a class="btn alt" href="/<?= e($slugs[$k]) ?>">En savoir plus<span class="sr"> sur <?= e(mb_strtolower($services[$k][0])) ?></span></a><a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a><a class="btn alt" href="/tarifs#<?= e($k) ?>">Voir les tarifs<span class="sr"> : <?= e(mb_strtolower($services[$k][0])) ?></span></a></span></article>
  <?php endforeach; ?></div>
</div></section>

<section class="band dark sv-need"><div class="wrap">
  <h2 data-r>Quel service pour quel besoin ?</h2>
  <ul class="sv-needs"><?php foreach ($needs as $j => [$t,$k]): if (!isset($slugs[$k])) continue; ?>
    <li data-r style="--i:<?= $j % 3 ?>"><a href="/<?= e($slugs[$k]) ?>"><span><?= e($t) ?></span><b><?= e($services[$k][0]) ?></b><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></li>
  <?php endforeach; ?></ul>
  <p data-r>Vous hésitez ? Décrivez votre projet : nous vous indiquons l’offre qui convient, ou si une solution sur mesure est plus adaptée.</p>
</div></section>

<?php if (!empty($faq)): ?>
<section class="band"><div class="wrap"><h2 class="center" data-r>Questions fréquentes</h2>
  <div class="faq" data-r><?php foreach ($faq as [$q,$a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Un besoin précis ?</h2><p class="lead" data-r style="--i:1">Indiquez-nous votre projet : vous recevez une première analyse et un devis écrit, sans engagement.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>