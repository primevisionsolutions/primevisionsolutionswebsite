<?php
// Page dédiée /simulateur : Simulateur interactif de budget & délai en temps réel + export PDF + envoi 1 clic.
$page          = 'simulateur';
$canonicalPath = '/simulateur';
$title         = 'Simulateur de budget site web, e-commerce & IA en temps réel | Prime Vision';
$desc          = 'Estimez instantanément le prix et le délai de votre site vitrine, boutique en ligne, application métier ou chatbot IA. Téléchargez votre devis estimatif en PDF.';
$extraCss      = ['/assets/css/tarifs.css', '/assets/css/simulator.css'];

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => $siteUrl.'/simulateur#app',
  'name'                => 'Simulateur de budget digital Prime Vision Solutions',
  'url'                 => $siteUrl.'/simulateur',
  'applicationCategory' => 'BusinessApplication',
  'operatingSystem'     => 'All',
  'offers'              => [
    '@type'         => 'Offer',
    'price'         => '0',
    'priceCurrency' => 'EUR',
  ],
];

include TEMPLATES_PATH.'/header.php';
?>

<section class="band dark center trf-hero">
  <span class="orb o1" data-par="-.08"></span>
  <span class="orb o2" data-par=".06"></span>
  <span class="orb o3" data-par="-.04"></span>
  <div class="wrap" style="position:relative">
    <p class="trf-kicker" data-r>Simulateur officiel en temps réel</p>
    <h1 class="post-h1" data-r style="--i:1">Estimez votre <span class="trf-grad">budget &amp; délai</span> en quelques clics</h1>
    <p class="lead" data-r style="--i:2">Sélectionnez votre besoin et vos options à partir de notre catalogue : visualisez immédiatement votre fourchette HT/TTC, téléchargez votre devis estimatif en PDF aux couleurs de Prime Vision Solutions, ou envoyez-le en un clic.</p>
    <ul class="trf-badges" data-r style="--i:3" aria-label="Avantages du simulateur">
      <li><?= icon('bolt') ?><span>Calcul instantané depuis notre catalogue</span></li>
      <li><?= icon('tag') ?><span>Export PDF immédiat &amp; personnalisé</span></li>
      <li><?= icon('check') ?><span>Envoi en 1 clic sans engagement</span></li>
      <li><?= icon('shield') ?><span>Code &amp; accès 100 % à vous</span></li>
    </ul>
  </div>
</section>

<?php
$simHideIntro = true;
include TEMPLATES_PATH.'/budget-simulator.php';
?>

<section class="band cta-band dark center">
  <?= parallax_img('parallax-2', '-.05') ?>
  <div class="wrap">
    <h2 data-r>Vous souhaitez comparer toutes nos formules ?</h2>
    <p class="lead" data-r style="--i:1">Consultez l’ensemble de notre grille tarifaire publique ou échangez directement avec notre équipe pour un chiffrage sur mesure.</p>
    <div class="actions" data-r style="--i:2">
      <a class="btn" href="/tarifs">Voir toute la grille tarifaire</a>
      <a class="btn alt" href="/realisations">Découvrir nos réalisations</a>
    </div>
  </div>
</section>

<script src="/assets/js/simulator.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/simulator.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
