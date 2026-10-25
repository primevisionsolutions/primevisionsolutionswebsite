<?php
$page = 'index';
$title = 'Agence digitale TPE & PME : sites web, applications et IA | Prime Vision';
$desc  = 'Agence digitale à Paris pour TPE et PME : création de site internet professionnel, application web sur mesure, boutique en ligne, chatbot IA et automatisation.';
$preloadWebp = '/assets/img/photos/site-scroll.webp';
$siteUrl = 'https://primevisionsolutions.fr';
if (!empty($faq)) {
  $extraSchema = [
    '@type'      => 'FAQPage',
    '@id'        => $siteUrl.'/#faq',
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
$dk = ['web', 'ai', 'maint'];
$why = [
  ['user',    'Un seul interlocuteur', 'Une même personne vous accompagne du premier cadrage jusqu’à la mise en ligne et au suivi.'],
  ['tag',     'Prix annoncés',         'Nos tarifs de départ hors taxes sont publics. Vous recevez un devis écrit détaillé avant tout démarrage.'],
  ['layers',  'Livraison par étapes',  'Maquette, prototype, développement : vous validez chaque jalon avant de passer au suivant.'],
  ['shield',  'Vous gardez la main',   'Le code source, les contenus et l’ensemble des accès vous appartiennent à la livraison.'],
  ['bolt',    'Rapide et bien référencé', 'Des pages légères, conçues d’abord pour le mobile et structurées pour le référencement naturel (SEO).'],
  ['message', 'Suivi & maintenance',   'Déploiement soigné, sauvegardes, sécurité et évolutions disponibles après la mise en production.'],
];
?>
<section class="band hero dark center">
  <span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span><span class="orb o3" data-par="-.04"></span>
  <div class="wrap">
    <h1 data-r>Sites internet, applications sur mesure et chatbots IA pour TPE et PME.</h1>
    <p class="lead" data-r style="--i:1">Des solutions digitales concrètes pour attirer de nouveaux clients et automatiser vos tâches métiers. Un seul interlocuteur, des tarifs annoncés.</p>
    <div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis gratuit</a><a class="btn alt" href="/tarifs">Consulter nos tarifs</a></div>
    <div class="stage" data-par="-.05">
      <svg class="links" viewBox="0 0 1000 620" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <g fill="none" stroke="rgba(255,255,255,.28)" stroke-width="1.5" stroke-dasharray="4 8"><path id="lk1" d="M420 300Q200 170 70 110"/><path id="lk2" d="M420 300Q700 130 870 40"/><path id="lk3" d="M420 300Q230 470 120 530"/><path id="lk4" d="M420 300Q760 330 960 300"/></g>
        <g fill="#00B8FF"><circle r="5"><animateMotion dur="4.5s" repeatCount="indefinite"><mpath href="#lk1"/></animateMotion></circle><circle r="5"><animateMotion dur="5.5s" begin="-1.5s" repeatCount="indefinite"><mpath href="#lk2"/></animateMotion></circle><circle r="5"><animateMotion dur="5s" begin="-3s" repeatCount="indefinite"><mpath href="#lk3"/></animateMotion></circle><circle r="5"><animateMotion dur="6s" begin="-2s" repeatCount="indefinite"><mpath href="#lk4"/></animateMotion></circle></g>
      </svg>
      <span class="chip c1" data-par="-.12"><?= icon('globe') ?>Site web</span><span class="chip c2" data-par=".08"><?= icon('spark') ?>Assistant IA</span><span class="chip c3" data-par="-.2"><?= icon('cart') ?>Boutique</span><span class="chip c4" data-par=".14"><?= icon('shield') ?>Sécurisé</span>
      <div class="lap" data-r style="--i:3" role="img" aria-label="Aperçu d’un site internet professionnel réalisé par Prime Vision Solutions sur ordinateur portable"><div class="lap-lid"><div class="lap-scr"><picture class="pic-c"><source srcset="/assets/img/photos/site-scroll.webp" type="image/webp"><img src="/assets/img/photos/site-scroll.jpg" alt="" width="1440" height="2600" fetchpriority="high" decoding="async"></picture></div></div><div class="lap-base"></div></div>
      <div class="ph-wrap" data-r style="--i:5"><?php include TEMPLATES_PATH.'/chat.php'; ?></div>
    </div>
  </div>
</section>

<section class="band"><div class="wrap"><p class="scrub">Des outils simples, rapides et faciles à faire évoluer, pour que vous vous concentriez sur votre métier.</p></div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r>Nos expertises digitales pour développer votre activité</h2>
  <p class="lead" data-r style="--i:1">Nous accompagnons les dirigeants de TPE et PME, entrepreneurs, cabinets d’architectes, bureaux d’études, agences de rénovation et entreprises de services partout en France.</p>
  <div class="tiles"><?php $i = 0; foreach ($services as $k => $s): $o = $tarifs[$k][1]; ?>
    <a class="tile t-<?= e($k) ?><?= in_array($k, $dk, true) ? ' dark' : '' ?>" href="/<?= e($slugs[$k]) ?>" data-r style="--i:<?= $i++ % 2 ?>"><h3><?= e($s[0]) ?></h3><p><?= e($s[1]) ?></p><span class="from">À partir de <?= euro((int)$o[0][1]) ?><?= e($tarifs[$k][0]) ?> HT</span><?= vis($k, 'tile-art') ?></a>
  <?php endforeach; ?></div>
</div></section>

<section class="band" style="padding-top:0"><div class="wrap">
  <h2 data-r>Une méthode claire, sans jargon technique</h2>
  <div class="feats"><?php foreach ($why as $i => [$ic, $t, $d]): ?><div class="feat" data-r style="--i:<?= $i % 3 ?>"><div class="ic"><?= icon($ic) ?></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div><?php endforeach; ?></div>
</div></section>

<section class="band dark"><div class="wrap split-ai">
  <div data-r><h2>Un chatbot IA qui qualifie vos demandes, jour et nuit.</h2><p class="lead">Intégré à votre site web, il répond aux questions fréquentes, recueille les demandes de devis ou de rendez-vous et passe le relais à votre équipe dès que nécessaire.</p>
  <ul class="checks"><li>Réponses instantanées basées sur vos informations vérifiées</li><li>Prise de rendez-vous et pré-qualification des demandes de devis</li><li>Automatisation des tâches répétitives et relais humain en un clic</li></ul>
  <div class="actions"><a class="btn" href="/chatbot-ia-et-automatisation">Découvrir nos solutions IA</a><a class="btn alt" href="/tarifs#ai">Voir les tarifs IA</a></div></div>
  <div class="ph-wrap2" data-r style="--i:1"><?php include TEMPLATES_PATH.'/chat.php'; ?></div>
</div></section>

<section class="band hm-demos" aria-labelledby="hm-demos-h">
  <div class="wrap">
    <div class="hm-demos-head center">
      <p class="hm-demos-kicker" data-r>Expériences interactives en direct</p>
      <h2 id="hm-demos-h" data-r style="--i:1">Essayez nos solutions avant même de demander votre devis.</h2>
      <p class="lead" data-r style="--i:2">Manipulation immédiate et gratuite : testez un assistant IA entraîné pour votre métier ou composez en direct le design et les fonctionnalités de votre futur site.</p>
    </div>

    <div class="hm-demos-grid">
      <a class="hm-demo-card hm-demo-ia" href="/demo-ia" data-r>
        <div class="hm-demo-vis" aria-hidden="true">
          <div class="hm-mini-phone">
            <span class="hm-mp-isl"></span>
            <div class="hm-mp-hd"><i></i><span>Assistant Métier 24h/24</span></div>
            <div class="hm-mp-b bot">Quel type de projet souhaitez-vous chiffrer ?</div>
            <div class="hm-mp-b usr">Rénovation 75 m² — 75015</div>
            <div class="hm-mp-b bot ok">✓ Secteur couvert · Fiche transmise</div>
          </div>
          <div class="hm-demo-tags">
            <span>Artisan / BTP</span>
            <span>Architecte &amp; Conseil</span>
            <span>E-commerce</span>
            <span>Services B2B</span>
          </div>
        </div>
        <div class="hm-demo-body">
          <span class="hm-demo-badge"><?= icon('spark') ?> 4 démonstrations sectorielles</span>
          <h3>Testez un Chatbot Métier sur mesure</h3>
          <p>Cliquez sur votre secteur d’activité et observez dans un vrai smartphone comment l’assistant qualifie vos chantiers, rendez-vous ou commandes.</p>
          <span class="hm-demo-go">Lancer la démo interactive <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
        </div>
      </a>

      <a class="hm-demo-card hm-demo-style" href="/configurateur-style" data-r style="--i:1">
        <div class="hm-demo-vis" aria-hidden="true">
          <div class="hm-mini-browser">
            <div class="hm-mb-top"><i></i><i></i><i></i><span>votre-entreprise.fr</span></div>
            <div class="hm-mb-body">
              <div class="hm-mb-swatches">
                <b style="background:#0B5CFF"></b>
                <b style="background:#059669"></b>
                <b style="background:#C2410C"></b>
                <b style="background:#6D28D9"></b>
                <em>Aa</em>
              </div>
              <div class="hm-mb-hero">
                <div class="hm-mb-lines"><span></span><span class="s"></span><i></i></div>
                <div class="hm-mb-pic"></div>
              </div>
            </div>
          </div>
          <div class="hm-demo-tags">
            <span>4 ambiances</span>
            <span>8 palettes</span>
            <span>Modules à la carte</span>
            <span> Mode aléatoire 🎲</span>
          </div>
        </div>
        <div class="hm-demo-body">
          <span class="hm-demo-badge"><?= icon('layers') ?> Studio de design en temps réel</span>
          <h3>Quel design pour votre futur site ?</h3>
          <p>Personnalisez l’ambiance, les couleurs, la typographie et les fonctionnalités souhaitées sur un vrai site miniature et joignez vos choix à votre devis.</p>
          <span class="hm-demo-go">Ouvrir le configurateur de style <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
        </div>
      </a>
    </div>
  </div>
</section>

<section class="band show dark"><?= parallax_img('parallax-1', '-.06') ?>
  <div class="wrap"><h2 data-r>Conçu pour durer.<br>Simple à faire évoluer.</h2>
  <ul class="checks" data-r style="--i:1"><li>Architecture web propre, rapide, documentée et transmissible</li><li>Contenus modifiables en autonomie et socle SEO soigné dès le départ</li><li>Déploiement sécurisé, sauvegardes et évolutions sans repartir de zéro</li></ul>
  <div class="actions" data-r style="--i:2"><a class="btn" href="/services">Explorer tous nos services</a><a class="btn alt" href="/about">Notre approche</a></div></div></section>

<?php $news = array_slice(blog_articles(), 0, 6); if ($news): ?>
<section class="band" aria-labelledby="news-h"><div class="wrap" data-news>
  <div class="news-head"><h2 id="news-h" data-r>Guides et conseils du blog</h2>
    <div class="news-nav"><button type="button" class="news-btn" data-dir="-1" aria-label="Articles précédents">←</button><button type="button" class="news-btn" data-dir="1" aria-label="Articles suivants">→</button></div></div>
  <div class="news-track" tabindex="0" role="region" aria-label="Derniers articles du blog">
  <?php foreach ($news as $na): ?>
    <article class="post-card">
      <a class="post-card-img" href="/blog/<?= e($na['slug']) ?>" tabindex="-1" aria-hidden="true"><?= photo($na['img'] ?? '', '', '') ?></a>
      <div class="post-card-b">
        <p class="post-meta"><span class="post-cat"><?= e($na['cat']) ?></span><time datetime="<?= e($na['date']) ?>"><?= e(blog_date($na['date'])) ?></time></p>
        <h3><a href="/blog/<?= e($na['slug']) ?>"><?= e($na['h1']) ?></a></h3>
        <p><?= e($na['desc']) ?></p>
        <a class="btn" href="/blog/<?= e($na['slug']) ?>">Lire l’article<span class="sr"> : <?= e($na['short'] ?? $na['h1']) ?></span></a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <div class="actions center" style="margin-top:1.5rem"><a class="btn alt" href="/blog">Voir tous nos guides</a></div>
</div></section>
<?php endif; ?>

<?php $cl = cms_clients(); if ($cl['items']): $rep = max(1, (int)ceil(8 / count($cl['items']))); ?>
<section class="band logos" aria-labelledby="logos-h"><div class="wrap"><h2 id="logos-h" class="center logos-h" data-r><?= e($cl['title']) ?></h2></div>
<div class="logos-view" style="--dur:<?= count($cl['items']) * $rep * 5 ?>s"><ul class="logos-track">
<?php for ($g = 0; $g < 2; $g++): for ($r = 0; $r < $rep; $r++): foreach ($cl['items'] as $c):
  $dup = $g || $r;
  $cRel = '/assets/img/clients/'.(string)$c['logo'];
  $cWebp = preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $cRel);
  $cWh = img_dims($cRel);
  $cImg = '<img src="'.e($cRel).'" alt="'.($dup ? '' : e($c['name'])).'"'.$cWh.' loading="lazy" decoding="async">';
  if ($cWebp && $cWebp !== $cRel && is_file(PUBLIC_PATH.$cWebp)) {
    $cImg = '<picture class="pic-c"><source srcset="'.e($cWebp).'" type="image/webp">'.$cImg.'</picture>';
  }
?>
  <li<?= $dup ? ' aria-hidden="true"' : '' ?>><?php if (!empty($c['url'])): ?><a class="logo-item" href="<?= e($c['url']) ?>" target="_blank" rel="noopener noreferrer"<?= $dup ? ' tabindex="-1"' : ' aria-label="'.e($c['name']).' (nouvel onglet)"' ?>><?= $cImg ?></a><?php else: ?><span class="logo-item"><?= $cImg ?></span><?php endif; ?></li>
<?php endforeach; endfor; endfor; ?>
</ul></div></section>
<?php endif; ?>

<?php $rz = array_values(array_slice(real_public(), 0, 3)); if ($rz): $rzn = count($rz); ?>
<section class="band dark rz-home" aria-labelledby="rz-h">
  <span class="orb o1" data-par="-.06"></span><span class="orb o2" data-par=".05"></span><span class="orb o3" data-par="-.03"></span>
  <div class="wrap">
    <div class="rz-head">
      <div><p class="rz-kicker" data-r>Réalisations</p><h2 id="rz-h" data-r style="--i:1">Des projets concrets, <span class="rz-grad">pensés pour durer.</span></h2><p class="lead" data-r style="--i:2">Découvrez nos dernières réalisations : sites vitrines, boutiques e-commerce, applications métiers et assistants IA.</p></div>
      <a class="btn" href="/realisations" data-r style="--i:3">Toutes nos réalisations</a>
    </div>
    <div class="rz-show rz-n<?= $rzn ?>"><?php foreach ($rz as $i => $r) echo real_card($r, $services, $i); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="band dark"><div class="wrap">
  <h2 data-r>Votre projet en cinq étapes maîtrisées.</h2>
  <ol class="steps">
    <li data-n="1" data-r><h3>Écoute et analyse</h3><p>Nous cadrons vos objectifs commerciaux, vos contraintes métiers et les attentes de vos clients.</p></li>
    <li data-n="2" data-r><h3>Conception UX/UI</h3><p>Nous définissons l’arborescence, les parcours, le design sur maquette et le périmètre exact.</p></li>
    <li data-n="3" data-r><h3>Développement sur mesure</h3><p>Nous construisons par étapes validées, avec des démonstrations régulières.</p></li>
    <li data-n="4" data-r><h3>Tests, SEO et performances</h3><p>Nous contrôlons mobile, accessibilité, référencement technique et vitesse de chargement.</p></li>
    <li data-n="5" data-r><h3>Mise en ligne et accompagnement</h3><p>Nous déployons en sécurité, vous remettons vos accès et restons disponibles pour faire évoluer l’outil.</p></li>
  </ol>
</div></section>

<section class="band"><div class="wrap"><h2 class="center" data-r>Questions fréquentes</h2>
  <div class="faq" data-r><?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
</div></section>

<section class="band cta-band dark center"><?= parallax_img('parallax-2', '-.05') ?><div class="wrap"><h2 data-r>Un projet web, applicatif ou IA en tête ?</h2><p class="lead" data-r style="--i:1">Décrivez votre besoin en quelques lignes. Vous recevez une première analyse et un devis écrit, sans engagement.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a><a class="btn alt" href="/tarifs">Voir la grille des tarifs</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
