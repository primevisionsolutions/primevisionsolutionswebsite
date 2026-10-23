<?php $page='services'; $title='Services web, e-commerce, applications et IA | Prime Vision'; $desc='Découvrez nos prestations : site vitrine, e-commerce, application métier, chatbot IA, automatisation, UX/UI et maintenance pour TPE et PME.';
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:4rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 data-r>Services web : sites, boutiques, applications, IA et maintenance</h1><p class="lead" data-r style="--i:1">Six services, un seul interlocuteur. Du site vitrine à l’assistant IA : choisissez ce dont vous avez besoin, nous nous occupons du reste.</p></div></section>
<?php $i=0; foreach ($services as $k=>$s): $d=$i++%2; $o=$tarifs[$k][1]; ?>
<section class="band svc<?= $d?' dark':'' ?><?= $i%4>1?' rev':'' ?>" id="<?= e($k) ?>"><div class="wrap">
  <div data-r><h2><a href="/<?= e($slugs[$k]) ?>"><?= e($s[0]) ?></a></h2><p class="lead"><?= e($s[1]) ?></p><ul class="checks"><?php foreach ($s[2] as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
  <p class="from">À partir de <?= euro((int)$o[0][1]) ?><?= e($tarifs[$k][0]) ?> HT</p>
  <div class="actions"><a class="btn" href="/contact?service=<?= e($k) ?>">Demander un devis</a><a class="btn alt" href="/<?= e($slugs[$k]) ?>">En savoir plus</a></div></div>
  <div data-r style="--i:1"><?php if ($k==='ai'): ?><div class="ph-wrap2"><?php include TEMPLATES_PATH.'/chat.php'; ?></div><?php else: ?><?= vis($k,'illus') ?><?php endif; ?></div>
</div></section>
<?php endforeach; ?>
<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Un besoin précis ?</h2><p class="lead" data-r style="--i:1">Indiquez-nous votre projet, nous revenons vers vous rapidement.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
