<?php $page='tarifs'; $title='Tarifs site web, e-commerce et chatbot IA | Prime Vision'; $desc='Consultez les tarifs indicatifs de nos sites web, boutiques en ligne, applications sur mesure, chatbots IA et forfaits de maintenance. Devis personnalisé.';
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:0"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 data-r>Tarifs de création de site web, boutique en ligne, application et chatbot IA</h1><p class="lead" data-r style="--i:1">Des prix clairs, dès le départ. Chaque offre indique un prix de départ et un délai indicatif. Votre devis fixe le prix exact, sans engagement.</p>
<?= photo('tarifs','Aperçu de trois offres de tarifs','stage-img') ?></div></section>
<nav class="pills" aria-label="Choisir un service"><?php foreach ($services as $k=>$s): ?><a class="pill" href="#<?= e($k) ?>"><?= e($s[0]) ?></a><?php endforeach; ?></nav>
<?php foreach ($services as $k=>$s): [$unit,$offers]=$tarifs[$k]; ?>
<section class="psec" id="<?= e($k) ?>"><div class="wrap">
  <h2 data-r><?= e($s[0]) ?></h2><p class="lead" data-r><?= e($s[1]) ?></p>
  <p data-r><a href="/<?= e($slugs[$k]) ?>">Découvrir le service : <?= e(mb_strtolower(mb_substr($s[0],0,1)).mb_substr($s[0],1)) ?></a></p>
  <div class="pcards"><?php foreach ($offers as $j=>$o): ?>
    <article class="pcard<?= !empty($o[4])?' feat':'' ?>" data-r style="--i:<?= (int)$j ?>">
      <?php if (!empty($o[4])): ?><span class="badge">Le plus demandé</span><?php endif; ?>
      <h3><?= e($o[0]) ?></h3>
      <p class="price"><small>À partir de</small><br><?= euro((int)$o[1]) ?><small><?= e($unit) ?> HT</small></p>
      <p class="delay"><?= $o[2] ? 'Délai indicatif : '.e($o[2]) : 'Sans durée minimale imposée' ?></p>
      <ul class="checks"><?php foreach ($o[3] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
      <a class="btn<?= empty($o[4])?' alt':'' ?>" href="/contact?service=<?= e($k) ?>&amp;offre=<?= urlencode($o[0]) ?>">Demander un devis<span class="sr"> pour <?= e($s[0]) ?>, offre <?= e($o[0]) ?></span></a>
    </article><?php endforeach; ?></div>
</div></section>
<?php endforeach; ?>
<section class="band"><div class="wrap prose">
  <h2 data-r>Ce qui fait varier le prix d’un projet</h2>
  <p data-r>Les prix affichés sont des prix de départ : ils correspondent à un périmètre précis, décrit dans chaque offre. Votre devis tient compte de quatre éléments principaux.</p>
  <ul class="checks" data-r>
    <li><strong>L’ampleur du projet</strong> : nombre de pages, d’écrans ou de produits à prévoir.</li>
    <li><strong>Les fonctions spécifiques</strong> : paiement en ligne, comptes utilisateurs, connexions à vos outils, espace client.</li>
    <li><strong>Les contenus</strong> : textes et images fournis par vos soins, ou rédigés et préparés avec nous.</li>
    <li><strong>Les délais</strong> : un calendrier serré peut demander une organisation particulière.</li>
  </ul>
  <p data-r>Tous les prix sont indiqués hors taxes. Les frais de tiers éventuels (nom de domaine, hébergement, licences, commissions de paiement) sont précisés dans le devis.</p>
  <h2 data-r>Questions fréquentes sur les tarifs</h2>
  <div class="faq" data-r>
    <details><summary>Pourquoi les prix sont-ils indiqués « à partir de » ?</summary><p>Chaque projet est différent. Le prix de départ correspond à l’offre de base ; le devis écrit fixe le prix exact après un premier échange.</p></details>
    <details><summary>Le devis est-il sans engagement ?</summary><p>Oui. Vous recevez un devis écrit avant tout démarrage et vous décidez ensuite.</p></details>
    <details><summary>Les prix incluent-ils la TVA ?</summary><p>Non, tous les prix affichés sont hors taxes.</p></details>
    <details><summary>Comment choisir entre deux offres ?</summary><p>Décrivez-nous votre projet : nous vous indiquons l’offre qui convient, ou si une solution sur mesure est plus adaptée.</p></details>
    <details><summary>La maintenance est-elle obligatoire ?</summary><p>Non. Vous pouvez gérer votre site vous-même ou nous confier la maintenance avec un forfait mensuel, sans durée minimale imposée.</p></details>
  </div>
</div></section>
<section class="band dark center"><div class="wrap"><h2 data-r>Besoin d’un prix précis ?</h2><p class="lead" data-r style="--i:1">Tous les tarifs sont indicatifs et hors taxes. Décrivez votre projet, nous vous répondons avec un devis détaillé.</p><div class="actions" data-r style="--i:2"><a class="btn" href="/contact">Demander un devis</a></div></div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
