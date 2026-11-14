<?php
http_response_code(404);
$page    = '404';
$noindex = true;
$title   = t('e404.h1').' (404) | '.SITE;
$desc    = t('e404.lead');
include TEMPLATES_PATH.'/header.php';
?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
  <div class="wrap" style="position:relative">
    <p class="rz-kicker" data-r style="justify-content:center"><?= e(t('e404.kicker')) ?></p>
    <h1 class="post-h1" data-r style="--i:1"><?= e(t('e404.h1')) ?></h1>
    <p class="lead" data-r style="--i:2"><?= e(t('e404.lead')) ?></p>
    <div class="actions" data-r style="--i:3">
      <a class="btn" href="/"><?= e(t('e404.home')) ?></a>
      <a class="btn alt" href="/services"><?= e(t('nav.services')) ?></a>
      <a class="btn alt" href="/tarifs"><?= e(t('nav.pricing')) ?></a>
      <a class="btn alt" href="/realisations"><?= e(t('nav.portfolio')) ?></a>
      <a class="btn alt" href="/contact"><?= e(t('nav.cta')) ?></a>
    </div>
  </div>
</section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
