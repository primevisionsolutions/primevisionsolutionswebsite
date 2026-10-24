<?php $page='index'; $title='Création de sites web et chatbots IA | Prime Vision Solutions'; $desc='Agence digitale pour TPE et PME : création de sites internet, applications sur mesure, boutiques en ligne et assistants IA. Demandez votre devis.';
include TEMPLATES_PATH.'/header.php'; $dk=['web','ai','maint'];
$why=[['user','Un seul interlocuteur','Une même personne vous répond, du premier échange à la mise en ligne.'],['tag','Prix annoncés','Nos tarifs de départ sont publiés. Vous recevez un devis écrit avant tout démarrage.'],['layers','Livraison par étapes','Vous validez chaque étape avant de passer à la suivante.'],['shield','Vous gardez la main','Le code, les contenus et les accès vous appartiennent.'],['bolt','Rapide et léger','Des pages qui se chargent vite, conçues d’abord pour le mobile.'],['message','Un suivi réactif','Après la livraison, nous restons disponibles pour la suite.']]; ?>
<section class="band hero dark center">
  <span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span><span class="orb o3" data-par="-.04"></span>
  <div class="wrap">
    <h1 data-r>Sites web, applications et chatbots IA pour TPE et PME.</h1>
    <p class="lead" data-r style="--i:1">Le numérique qui travaille pour votre entreprise. Un seul interlocuteur, des prix annoncés.</p>
    <div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div>
    <div class="stage" data-par="-.05">
      <svg class="links" viewBox="0 0 1000 620" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <g fill="none" stroke="rgba(255,255,255,.28)" stroke-width="1.5" stroke-dasharray="4 8"><path id="lk1" d="M420 300Q200 170 70 110"/><path id="lk2" d="M420 300Q700 130 870 40"/><path id="lk3" d="M420 300Q230 470 120 530"/><path id="lk4" d="M420 300Q760 330 960 300"/></g>
        <g fill="#00B8FF"><circle r="5"><animateMotion dur="4.5s" repeatCount="indefinite"><mpath href="#lk1"/></animateMotion></circle><circle r="5"><animateMotion dur="5.5s" begin="-1.5s" repeatCount="indefinite"><mpath href="#lk2"/></animateMotion></circle><circle r="5"><animateMotion dur="5s" begin="-3s" repeatCount="indefinite"><mpath href="#lk3"/></animateMotion></circle><circle r="5"><animateMotion dur="6s" begin="-2s" repeatCount="indefinite"><mpath href="#lk4"/></animateMotion></circle></g>
      </svg>
      <span class="chip c1" data-par="-.12"><?= icon('globe') ?>Site web</span><span class="chip c2" data-par=".08"><?= icon('spark') ?>Assistant IA</span><span class="chip c3" data-par="-.2"><?= icon('cart') ?>Boutique</span><span class="chip c4" data-par=".14"><?= icon('shield') ?>Sécurisé</span>
      <div class="lap" data-r style="--i:3" role="img" aria-label="Un site web affiché sur un ordinateur portable"><div class="lap-lid"><div class="lap-scr"><img src="/assets/img/photos/site-scroll.jpg" alt="" width="1440" height="2600"></div></div><div class="lap-base"></div></div>
      <div class="ph-wrap" data-r style="--i:5"><?php include TEMPLATES_PATH.'/chat.php'; ?></div>
    </div>
  </div>
</section>

<section class="band"><div class="wrap"><p class="scrub">Des outils simples, rapides et faciles à faire évoluer, pour que vous vous concentriez sur votre métier.</p></div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r>Tout ce qu’il faut pour avancer en ligne.</h2>
  <div class="tiles"><?php $i=0; foreach ($services as $k=>$s): $o=$tarifs[$k][1]; ?>
    <a class="tile t-<?= $k ?><?= in_array($k,$dk)?' dark':'' ?>" href="/<?= $slugs[$k] ?>" data-r style="--i:<?= $i++ % 2 ?>"><h3><?= $s[0] ?></h3><p><?= $s[1] ?></p><span class="from">À partir de <?= euro($o[0][1]) ?><?= $tarifs[$k][0] ?> HT</span><?= vis($k,'tile-art') ?></a>
  <?php endforeach; ?></div>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r>Simple, clair, à votre rythme.</h2>
  <div class="feats"><?php foreach ($why as $i=>[$ic,$t,$d]): ?><div class="feat" data-r style="--i:<?= $i%3 ?>"><div class="ic"><?= icon($ic) ?></div><h3><?= $t ?></h3><p><?= $d ?></p></div><?php endforeach; ?></div>
</div></section>

<section class="band dark"><div class="wrap split-ai">
  <div data-r><h2>Un assistant qui répond à vos clients, jour et nuit.</h2><p class="lead">Il répond aux questions fréquentes, prend les rendez-vous et vous passe le relais quand c’est nécessaire.</p>
  <ul class="checks"><li>Réponses instantanées aux questions fréquentes</li><li>Prise de rendez-vous et demandes de devis</li><li>Transmission à un humain en un clic</li></ul><a class="btn" href="/tarifs#ai">Voir l’offre IA</a></div>
  <div class="ph-wrap2" data-r style="--i:1"><?php include TEMPLATES_PATH.'/chat.php'; ?></div>
</div></section>

<section class="band show dark"><img class="bgimg" src="/assets/img/photos/parallax-1.jpg" alt="" loading="lazy" data-par="-.06">
  <div class="wrap"><h2 data-r>Conçu pour durer.<br>Simple à faire évoluer.</h2>
  <ul class="checks" data-r style="--i:1"><li>Une base technique propre, documentée et transmissible</li><li>Des contenus que vous pouvez modifier vous-même</li><li>Des évolutions possibles à tout moment, sans repartir de zéro</li></ul>
  <div class="actions" data-r style="--i:2"><a class="btn" href="/services">Découvrir les services</a></div></div></section>

<?php $news = array_slice(blog_articles(), 0, 6); if ($news): ?>
<section class="band" aria-labelledby="news-h"><div class="wrap" data-news>
  <div class="news-head"><h2 id="news-h" data-r>Actualités du blog</h2>
    <div class="news-nav"><button type="button" class="news-btn" data-dir="-1" aria-label="Articles précédents">←</button><button type="button" class="news-btn" data-dir="1" aria-label="Articles suivants">→</button></div></div>
  <div class="news-track" tabindex="0" role="region" aria-label="Derniers articles du blog">
  <?php foreach ($news as $na): ?>
    <article class="post-card">
      <a class="post-card-img" href="/blog/<?= $na['slug'] ?>" tabindex="-1" aria-hidden="true"><?= photo($na['img'] ?? '', '', '') ?></a>
      <div class="post-card-b">
        <p class="post-meta"><span class="post-cat"><?= htmlspecialchars($na['cat']) ?></span><time datetime="<?= $na['date'] ?>"><?= blog_date($na['date']) ?></time></p>
        <h3><a href="/blog/<?= $na['slug'] ?>"><?= htmlspecialchars($na['h1']) ?></a></h3>
        <p><?= htmlspecialchars($na['desc']) ?></p>
        <a class="btn" href="/blog/<?= $na['slug'] ?>">Lire plus<span class="sr"> : <?= htmlspecialchars($na['short'] ?? $na['h1']) ?></span></a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <div class="actions center" style="margin-top:1.5rem"><a class="btn alt" href="/blog">Voir tous les articles</a></div>
</div></section>
<?php endif; ?>

<?php $cl = cms_clients(); if ($cl['items']): $rep = max(1, (int)ceil(8 / count($cl['items']))); ?>
<section class="band logos" aria-labelledby="logos-h"><div class="wrap"><h2 id="logos-h" class="center logos-h" data-r><?= htmlspecialchars($cl['title']) ?></h2></div>
<div class="logos-view" style="--dur:<?= count($cl['items']) * $rep * 5 ?>s"><ul class="logos-track">
<?php for ($g = 0; $g < 2; $g++): for ($r = 0; $r < $rep; $r++): foreach ($cl['items'] as $c): $dup = $g || $r;
  $img = '<img src="/assets/img/clients/'.htmlspecialchars($c['logo']).'" alt="'.($dup ? '' : htmlspecialchars($c['name'])).'" loading="lazy" decoding="async">'; ?>
  <li<?= $dup ? ' aria-hidden="true"' : '' ?>><?php if (!empty($c['url'])): ?><a class="logo-item" href="<?= htmlspecialchars($c['url']) ?>" target="_blank" rel="noopener noreferrer"<?= $dup ? ' tabindex="-1"' : ' aria-label="'.htmlspecialchars($c['name']).' (nouvel onglet)"' ?>><?= $img ?></a><?php else: ?><span class="logo-item"><?= $img ?></span><?php endif; ?></li>
<?php endforeach; endfor; endfor; ?>
</ul></div></section>
<?php endif; ?>

<?php $rz = array_values(array_slice(real_public(), 0, 3)); if ($rz): $rzn = count($rz); ?>
<section class="band dark rz-home" aria-labelledby="rz-h">
  <span class="orb o1" data-par="-.06"></span><span class="orb o2" data-par=".05"></span><span class="orb o3" data-par="-.03"></span>
  <div class="wrap">
    <div class="rz-head">
      <div><p class="rz-kicker" data-r>Réalisations</p><h2 id="rz-h" data-r style="--i:1">Des projets concrets, <span class="rz-grad">pensés pour durer.</span></h2><p class="lead" data-r style="--i:2">Découvrez nos derniers projets : sites, boutiques, applications et assistants IA.</p></div>
      <a class="btn" href="/realisations" data-r style="--i:3">Toutes nos réalisations</a>
    </div>
    <div class="rz-show rz-n<?= $rzn ?>"><?php foreach ($rz as $i => $r) echo real_card($r, $services, $i); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="band dark"><div class="wrap">
  <h2 data-r>Cinq étapes, un point à chacune.</h2>
  <ol class="steps">
    <li data-n="1" data-r><h3>Écoute et analyse</h3><p>Nous cadrons vos objectifs, vos contraintes et vos utilisateurs.</p></li>
    <li data-n="2" data-r><h3>Conception</h3><p>Nous définissons le parcours, le design et le périmètre exact.</p></li>
    <li data-n="3" data-r><h3>Développement</h3><p>Nous construisons par étapes, avec une démonstration régulière.</p></li>
    <li data-n="4" data-r><h3>Tests et ajustements</h3><p>Nous vérifions, corrigeons et optimisons les performances.</p></li>
    <li data-n="5" data-r><h3>Mise en ligne et suivi</h3><p>Nous publions, puis nous restons disponibles.</p></li>
  </ol>
</div></section>

<section class="band"><div class="wrap"><h2 class="center" data-r>Questions fréquentes</h2>
  <div class="faq" data-r><?php foreach ($faq as [$q,$a]): ?><details><summary><?= $q ?></summary><p><?= $a ?></p></details><?php endforeach; ?></div>
</div></section>

<section class="band cta-band dark center"><img class="bgimg" src="/assets/img/photos/parallax-2.jpg" alt="" loading="lazy" data-par="-.05"><div class="wrap"><h2 data-r>Un projet en tête ?</h2><p class="lead" data-r style="--i:1">Décrivez-le en quelques lignes. Vous recevez une première analyse et un devis écrit.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
