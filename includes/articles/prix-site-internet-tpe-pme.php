<?php
// Article de blog. Les prix « Prime Vision » sont lus dans config.php : ils restent donc identiques à ceux de /tarifs.
return [
  'slug'     => 'prix-site-internet-tpe-pme',
  'title'    => 'Prix d’un site internet pour TPE et PME en 2026 | Prime Vision',
  'h1'       => 'Combien coûte un site internet pour une TPE ou une PME en 2026 ?',
  'short'    => 'Prix d’un site internet pour une TPE ou une PME',
  'desc'     => 'Site vitrine, e-commerce, sur mesure : fourchettes de prix, coûts cachés et conseils pour comparer vos devis et choisir un site adapté à votre budget.',
  'date'     => '2026-10-23',
  'updated'  => '2026-10-23',
  'cat'      => 'Site web',
  'keywords' => ['prix site internet', 'création site internet PME', 'tarif site vitrine', 'devis site web', 'coût site e-commerce'],
  'img'      => 'tarifs',
  'imgAlt'   => 'Ordinateur portable affichant un site web et une grille de tarifs',
  'service'  => 'web',
  'body'     => function (array $tarifs, array $slugs): string { ob_start(); ?>
<p class="lead-p"><strong>En bref :</strong> pour une TPE ou une PME, un site vitrine professionnel coûte généralement entre <strong>1 500 € et 4 000 €</strong>, une boutique en ligne entre <strong>2 000 € et 10 000 €</strong>, et il faut ajouter quelques dizaines d’euros par mois de frais récurrents. Ce qui fait vraiment varier le prix, c’est le périmètre : nombre de pages, fonctionnalités, rédaction, délai.</p>

<p>Demander « combien coûte un site internet » revient à demander « combien coûte un véhicule » : tout dépend de ce que vous mettez dedans. Voici comment lire les prix du marché, ce qu’ils comprennent, et comment comparer deux devis sans vous tromper.</p>

<h2>Les prix d’un site internet en un coup d’œil</h2>
<p>Les fourchettes ci-dessous sont des ordres de grandeur couramment constatés en France pour un projet réalisé par un freelance ou une petite agence. Elles ne remplacent pas un devis, mais elles vous aident à repérer une offre anormalement basse ou trop élevée.</p>
<div class="tbl-wrap"><table>
<caption class="sr">Fourchettes de prix indicatives selon le type de site</caption>
<thead><tr><th scope="col">Type de projet</th><th scope="col">Budget indicatif (HT)</th><th scope="col">Pour qui ?</th></tr></thead>
<tbody>
<tr><th scope="row">Site d’une page</th><td>500 € à 1 500 €</td><td>Être trouvé et joignable : artisan, indépendant, démarrage d’activité</td></tr>
<tr><th scope="row">Site vitrine de 5 à 10 pages</th><td>1 500 € à 4 000 €</td><td>Présenter ses services, rassurer, générer des demandes de devis</td></tr>
<tr><th scope="row">Site avec blog ou fonctions spécifiques</th><td>3 000 € à 8 000 €</td><td>Attirer du trafic, réserver en ligne, espace client</td></tr>
<tr><th scope="row">Boutique en ligne</th><td>2 000 € à 10 000 € et plus</td><td>Vendre des produits, gérer paiement, livraison et commandes</td></tr>
</tbody></table></div>

<h2>Ce qui fait varier le prix de création d’un site</h2>
<ul>
<li><strong>Le nombre de pages.</strong> Une page « services » détaillée par prestation demande plus de travail (et rapporte plus en référencement) qu’une simple page d’accueil.</li>
<li><strong>Le design.</strong> Un modèle adapté coûte moins cher qu’une création sur mesure, mais se ressemble d’un site à l’autre.</li>
<li><strong>La rédaction.</strong> Des textes écrits pour vos clients et vos mots-clés prennent du temps. Fournir vous-même des textes soignés réduit la facture.</li>
<li><strong>Les fonctionnalités.</strong> Formulaire de contact, prise de rendez-vous, paiement en ligne, espace client, connexion à vos outils : chacune ajoute du développement.</li>
<li><strong>Le délai.</strong> Un projet urgent mobilise plus de ressources et coûte plus cher.</li>
</ul>

<h2>Les coûts annexes souvent oubliés</h2>
<p>Le devis de création n’est qu’une partie du budget. Prévoyez aussi :</p>
<ul>
<li><strong>Le nom de domaine :</strong> de l’ordre d’une dizaine d’euros par an pour un .fr, à renouveler chaque année.</li>
<li><strong>L’hébergement :</strong> de quelques euros à une vingtaine d’euros par mois selon le trafic et les besoins techniques.</li>
<li><strong>La maintenance :</strong> mises à jour, sauvegardes et sécurité. Chez nous, la <a href="/<?= $slugs['maint'] ?>">maintenance de site web</a> démarre à <strong><?= euro($tarifs['maint'][1][0][1]) ?> HT par mois</strong>.</li>
<li><strong>Les contenus :</strong> photos professionnelles, logo, textes si vous ne les rédigez pas vous-même.</li>
<li><strong>Les obligations légales :</strong> mentions légales, politique de confidentialité et, si vous utilisez des traceurs soumis au consentement, un bandeau cookies conforme.</li>
</ul>

<h2>Constructeur en ligne, WordPress ou site sur mesure ?</h2>
<p>Les <strong>constructeurs en ligne</strong> sont économiques et rapides à démarrer, mais vous restez dépendant de la plateforme et de son abonnement. <strong>WordPress</strong> offre beaucoup de flexibilité et d’extensions, à condition de le mettre à jour régulièrement pour limiter les failles de sécurité. Un <strong>site sur mesure</strong> léger se charge plus vite et se règle exactement sur votre besoin, mais demande un prestataire compétent. Le bon choix dépend de votre budget, de votre autonomie et de ce que vous attendez du site dans trois ans.</p>

<h2>Comment comparer deux devis de site internet</h2>
<p>Deux devis au même montant peuvent couvrir des choses très différentes. Vérifiez point par point :</p>
<ol>
<li>Le <strong>périmètre écrit</strong> : nombre de pages, fonctionnalités, nombre d’allers-retours de corrections.</li>
<li>La <strong>propriété du code et des contenus</strong> : vous doivent-ils être remis à la livraison ?</li>
<li>Le <strong>référencement de base</strong> : balises, vitesse, version mobile, plan du site. Est-il inclus ou facturé à part ?</li>
<li>Le <strong>délai</strong> et le calendrier des validations.</li>
<li>Les <strong>frais récurrents</strong> : hébergement, maintenance, licences et leur durée d’engagement.</li>
<li>Les <strong>conditions de paiement</strong> : acompte, étapes, solde à la livraison.</li>
</ol>

<h2>Nos prix de départ chez Prime Vision Solutions</h2>
<p>Nos tarifs sont publics, en euros hors taxes. Le devis écrit fixe ensuite le prix exact, sans engagement.</p>
<ul>
<?php foreach ($tarifs['web'][1] as $o): ?>
<li><strong><?= $o[0] ?></strong> : à partir de <strong><?= euro($o[1]) ?> HT</strong>, délai indicatif de <?= $o[2] ?>. <?= implode(', ', array_map(fn($p) => lcfirst($p), $o[3])) ?>.</li>
<?php endforeach; ?>
<li><strong>Boutique en ligne</strong> : à partir de <strong><?= euro($tarifs['shop'][1][0][1]) ?> HT</strong> (formule Démarrage).</li>
</ul>
<p>Pour le détail de chaque formule, consultez notre page <a href="/<?= $slugs['web'] ?>">création de site web</a>, notre offre de <a href="/<?= $slugs['shop'] ?>">boutique en ligne</a> et la <a href="/tarifs">grille complète des tarifs</a>.</p>

<h2>Questions fréquentes</h2>
<h3>Peut-on avoir un site professionnel pour moins de 500 € ?</h3>
<p>C’est possible avec un constructeur en ligne et vos propres textes, mais le résultat sera limité (peu de personnalisation, référencement basique, dépendance à la plateforme). Pour un site qui doit générer des demandes, prévoyez plutôt un budget supérieur.</p>
<h3>Combien de temps faut-il pour créer un site internet ?</h3>
<p>Comptez de une à deux semaines pour un site d’une page et de trois à huit semaines pour un site de plusieurs pages ou sur mesure. Le délai dépend surtout de la rapidité avec laquelle vous fournissez textes, images et validations.</p>
<h3>Le référencement est-il inclus dans le prix ?</h3>
<p>Un référencement de base (titres, descriptions, structure des pages, vitesse, version mobile, plan du site) devrait toujours être inclus. Le référencement dans la durée (contenus, articles, popularité) est un travail continu, et aucun prestataire sérieux ne peut garantir une position sur Google.</p>
<h3>Dois-je prévoir un budget de maintenance ?</h3>
<p>Oui. Un site non mis à jour finit par devenir lent ou vulnérable. Un forfait mensuel de maintenance (mises à jour, sauvegardes, surveillance) est la façon la plus simple de rester tranquille.</p>

<div class="post-cta">
<h2>Parlons de votre projet</h2>
<p>Décrivez-nous votre activité et votre besoin : vous recevez un devis écrit, au prix exact, sans engagement.</p>
<div class="actions"><a class="btn" href="/contact?service=web">Demander un devis</a><a class="btn alt" href="/tarifs">Voir les tarifs</a></div>
</div>
<?php return ob_get_clean(); },
];
