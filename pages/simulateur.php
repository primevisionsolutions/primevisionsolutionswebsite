<?php
// Page dédiée /simulateur : Simulateur interactif de budget & délai en temps réel + export PDF + envoi 1 clic.
$page          = 'simulateur';
$canonicalPath = '/simulateur';
$title         = t('sim.seo.title');
$desc          = t('sim.seo.desc');
$extraCss      = ['/assets/css/tarifs.css', '/assets/css/simulator.css'];
$simPageLang   = pvs_current_lang();

$siteUrl = 'https://primevisionsolutions.fr';
$extraSchema = [
  '@type'               => 'WebApplication',
  '@id'                 => pvs_canonical_for_lang($siteUrl.'/simulateur').'#app',
  'name'                => match ($simPageLang) {
    'en'    => 'Prime Vision Solutions Digital Budget Estimator',
    'it'    => 'Simulatore di budget digitale Prime Vision Solutions',
    default => 'Simulateur de budget digital Prime Vision Solutions',
  },
  'url'                 => pvs_canonical_for_lang($siteUrl.'/simulateur'),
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
    <p class="trf-kicker" data-r><?= e(t('sim.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:1"><?= e(t('sim.h1_1')) ?> <span class="trf-grad"><?= e(t('sim.h1_2')) ?></span> <?= e(t('sim.h1_3')) ?></h1>
    <p class="lead" data-r style="--i:2"><?= e(t('sim.lead')) ?></p>
    <ul class="trf-badges" data-r style="--i:3" aria-label="<?= match ($simPageLang) { 'en' => 'Estimator highlights', 'it' => 'Vantaggi del simulatore', default => 'Avantages du simulateur' } ?>">
      <li><?= icon('bolt') ?><span><?= e(t('sim.bdg.1', 'Calcul instantané depuis notre catalogue')) ?></span></li>
      <li><?= icon('tag') ?><span><?= e(t('sim.bdg.2', 'Export PDF immédiat & personnalisé')) ?></span></li>
      <li><?= icon('check') ?><span><?= e(t('sim.bdg.3', 'Envoi en 1 clic sans engagement')) ?></span></li>
      <li><?= icon('shield') ?><span><?= e(t('sim.bdg.4', 'Code & accès 100 % à vous')) ?></span></li>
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
    <h2 data-r><?= e(t('sim.cta.h2', 'Vous souhaitez comparer toutes nos formules ?')) ?></h2>
    <p class="lead" data-r style="--i:1"><?= e(t('sim.cta.lead', 'Consultez l’ensemble de notre grille tarifaire publique ou échangez directement avec notre équipe pour un chiffrage sur mesure.')) ?></p>
    <div class="actions" data-r style="--i:2">
      <a class="btn" href="/tarifs"><?= e(t('sim.cta.btn1', 'Voir toute la grille tarifaire')) ?></a>
      <a class="btn alt" href="/realisations"><?= e(t('sim.cta.btn2', 'Découvrir nos réalisations')) ?></a>
    </div>
  </div>
</section>

<script src="/assets/js/simulator.js?v=<?= filemtime(PUBLIC_PATH.'/assets/js/simulator.js') ?>" defer></script>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
