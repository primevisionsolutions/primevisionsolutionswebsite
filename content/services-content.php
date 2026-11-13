<?php
// Contenu détaillé des 8 pages de service (URL propres définies dans config/catalog.php et Router.php).
// Les tarifs et délais des cartes viennent directement de $tarifs (config/catalog.php) pour rester cohérents avec /tarifs.
$svc = [

'web' => [
 'title'  => 'Création de site internet professionnel | Prime Vision',
 'desc'   => 'Création de site internet professionnel pour TPE et PME : design mobile-first, SEO technique et code source à vous, dès {prix} HT. Devis gratuit.',
 'h1'     => 'Création de site internet professionnel sur mesure pour TPE et PME',
 'h2'     => 'Pourquoi confier la création de votre site internet professionnel à un interlocuteur unique',
 'imgAlt' => 'Maquette responsive d’un site internet professionnel pour TPE et PME',
 'intro'  => [
  'Un projet de création site internet professionnel doit servir votre développement commercial : expliquer clairement votre métier en quelques secondes, rassurer vos prospects sur smartphone comme sur ordinateur et convertir vos visites en demandes de devis qualifiées. Chez Prime Vision Solutions, un interlocuteur unique pilote toute la réalisation, du cadrage éditorial jusqu’à la mise en ligne HTTPS.',
  'Plutôt que d’empiler des extensions lourdes, nous concevons une architecture légère, rapide et structurée dès le départ pour le référencement naturel : hiérarchie H1-H3, balises méta calibrées, maillage interne, données structurées Schema.org, sitemap XML et Core Web Vitals.',
  'Pour une création ou la refonte d’un site vieillissant, nous co-rédigeons les textes avec vous autour des vraies questions de vos clients. À la livraison, vous détenez 100 % du code source, des contenus, du domaine et des accès, sans abonnement captif.',
 ],
 'who' => [
  'Artisans, commerçants, restaurateurs et professions libérales voulant une vitrine rapide sur mobile et facile à contacter',
  'Cabinets d’architectes, bureaux d’études, sociétés de conseil et entreprises du bâtiment valorisant leurs réalisations',
  'Dirigeants de TPE et PME dont le site actuel est lent, daté sur smartphone ou absent sur Google',
  'Structures en croissance dédiant une page optimisée à chaque prestation pour capter une demande régulière en France',
 ],
 'inc' => [
  ['Design sur mesure mobile-first', 'Maquette fidèle à votre identité, validée avant intégration et conçue d’abord pour la lecture sur smartphone.'],
  ['Accompagnement éditorial', 'Structuration de vos arguments métiers et rédaction claire orientée vers la demande de devis.'],
  ['Socle SEO technique et sémantique', 'URLs propres, balises uniques, Schema.org, images WebP dimensionnées et temps de réponse maîtrisé.'],
  ['Formulaires protégés et statistiques RGPD', 'Réception directe des demandes par e-mail, anti-spam sans friction et suivi d’audience conforme.'],
  ['Propriété intégrale du code et des accès', 'Remise complète des sources, de la base et des identifiants : vous restez libre de votre hébergeur.'],
  ['Prise en main ou suivi mensuel', 'Formation courte pour modifier vos textes en autonomie, ou forfait de maintenance sans engagement.'],
 ],
 'how' => [
  ['Cadrage métier et arborescence (jours 1 à 4)', 'Définition de vos objectifs commerciaux, des requêtes visées sur Google, du plan des pages et des appels à l’action prioritaires.'],
  ['Maquette visuelle et rédaction (semaines 1 à 2)', 'Présentation du design mobile et bureau ainsi que des textes rédigés avec vous ; ajustements jusqu’à validation complète avant développement.'],
  ['Développement, optimisation et recette (semaines 2 à 6 selon l’offre)', 'Intégration propre, compression WebP, contrôle d’accessibilité, tests multi-écrans et vérification complète des formulaires et redirections éventuelles.'],
  ['Mise en ligne HTTPS et suivi d’indexation', 'Déploiement sur votre domaine, déclaration du sitemap dans Google Search Console et point de contrôle post-lancement. Délais indicatifs annoncés : 1 à 2 semaines (Essentiel), 3 à 4 semaines (Professionnel) ou 5 à 8 semaines (Sur mesure).'],
 ],
 'tech_section' => [
  'h2'   => 'Technologies choisies pour un site vitrine rapide, sûr et durable',
  'lead' => 'Le choix technique conditionne directement la vitesse d’affichage, la sécurité et le coût d’entretien de votre site sur trois à cinq ans.',
  'items' => [
   ['PHP 8 / Symfony & HTML5 sémantique', 'Un rendu serveur direct, léger et hébergeable sur tout environnement européen standard, offrant un temps de réponse très court sans dépendre d’une trentaine de plugins tiers.'],
   ['CSS moderne & JavaScript ES2024 sobre', 'Animations fluides sans bibliothèques superflues, politique de sécurité stricte (CSP) et absence de décalage de mise en page (CLS) sur mobile.'],
   ['Médias WebP adaptatifs & cache HTTP', 'Dimensionnement précis des visuels, chargement différé hors écran et mise en cache publique pour accélérer la navigation entre vos pages.'],
   ['Données structurées JSON-LD & RGPD', 'Balisage Schema.org validé pour éclairer Google sur votre entreprise, vos services et votre FAQ, avec gestion sobre des cookies.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Budget transparent, simulateurs et prototypes de démonstration',
  'paragraphs' => [
   'Nos prix de départ hors taxes sont publiés sans ambiguïté sur notre <a href="/tarifs#web">grille complète des tarifs</a> : <strong>790 € HT</strong> pour la formule Essentiel (site d’une page livré en 1 à 2 semaines, nom de domaine et mise en ligne inclus), <strong>1 490 € HT</strong> pour la formule Professionnel (jusqu’à 6 pages sur mesure en 3 à 4 semaines avec rédaction accompagnée) et <strong>2 900 € HT</strong> pour la formule Sur mesure (5 à 8 semaines avec fonctionnalités spécifiques, blog ou espace client).',
   'Vous souhaitez affiner votre enveloppe ou tester une direction visuelle avant de nous solliciter ? Estimez vos options en deux minutes sur notre <a href="/simulateur?service=web">simulateur de budget en ligne</a>, composez vos couleurs et modules dans le <a href="/configurateur-style">configurateur de style</a>, ou lancez un <a href="/audit-gratuit">audit gratuit</a> si vous possédez déjà un site à refondre.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture',
    'title' => 'Plateforme web éditoriale pour un cabinet d’architecture',
    'desc'  => 'Démonstrateur mettant en scène un portfolio haute définition en WebP, un filtrage par typologie de projet et un formulaire de contact qualifié.',
   ],
  ],
 ],
 'faq' => [
  ['Combien de pages prévoir pour un site vitrine de TPE ou PME ?', 'Une page unique (offre Essentiel dès 790 € HT) suffit pour lancer rapidement une présence claire. Dès que vous proposez plusieurs métiers distincts, un site de 5 à 6 pages (offre Professionnel dès 1 490 € HT) permet de cibler une intention de recherche précise par page sur Google.'],
  ['Vaut-il mieux un développement sur mesure léger ou un CMS comme WordPress ?', 'Un CMS généraliste convient à une rédaction pluriquotidienne mais impose l’entretien constant d’extensions tierces. Pour une TPE ou PME qui privilégie vitesse, sécurité et simplicité ciblée, une architecture sur mesure sobre offre de meilleures performances et moins de maintenance corrective.'],
  ['Suis-je réellement propriétaire du site, du domaine et du code source ?', 'Oui, intégralement. Dès le règlement final, le code source, les visuels créés, les textes et les accès d’hébergement vous sont remis sans aucun contrat de location mensuelle.'],
  ['Comment se passe la refonte d’un site existant sans perdre mon référencement ?', 'Nous relevons toutes vos URLs déjà positionnées et déployons à la mise en ligne un plan de redirections permanentes 301 page à page afin de préserver votre historique acquis sur Google.'],
  ['Qui rédige les textes et fournit les photographies du site ?', 'Nous co-rédigeons les textes avec vous après un entretien structuré sur votre activité, et nous optimisons vos photos réelles d’équipe, d’atelier ou de chantiers, bien plus crédibles que des banques d’images génériques.'],
  ['Que se passe-t-il après la mise en ligne du site internet ?', 'Vous gérez votre site en autonomie grâce à la prise en main incluse, ou nous confiez sauvegardes, sécurité et évolutions via un forfait dès 49 € HT/mois sans durée minimale.'],
 ],
 'rel' => ['maint', 'ux', 'shop'],
],

'shop' => [
 'title'  => 'Création de site e-commerce sur mesure | Prime Vision',
 'desc'   => 'Création de site e-commerce sur mesure dès {prix} HT : catalogue optimisé SEO, paiement sécurisé, livraisons et gestion des commandes. Devis gratuit.',
 'h1'     => 'Création de site e-commerce sur mesure pour TPE et PME',
 'h2'     => 'Réussir votre création site e-commerce avec un tunnel d’achat rapide et rassurant',
 'imgAlt' => 'Interface de création site e-commerce avec catalogue produits et paiement sécurisé',
 'intro'  => [
  'Créer un site e-commerce rentable ne se résume pas à mettre un catalogue en ligne : chaque seconde de chargement gagnée sur mobile, chaque filtre produit lisible et chaque étape simplifiée dans le panier agissent directement sur le passage de commande. Nous concevons des boutiques en ligne pensées pour convertir vos visiteurs tout en simplifiant votre préparation logistique quotidienne.',
  'Dès le cadrage, nous partons de vos contraintes opérationnelles réelles : nombre de références, déclinaisons (tailles, coloris, conditionnements), modes d’expédition, retrait en magasin (click & collect), règles de TVA, facturation automatique et gestion des retours. Vous disposez d’un back-office clair qui ne transforme pas vos fins de journée en saisie administrative.',
  'Construite sur un socle technique propre et conforme aux exigences bancaires européennes (DSP2 / 3D Secure v2), votre boutique intègre nativement le référencement des catégories et des fiches produits. À la livraison, le code, la base clients, le catalogue et les comptes d’encaissement sont ouverts directement au nom de votre société.',
 ],
 'who' => [
  'Commerçants indépendants, artisans et producteurs souhaitant compléter leur point de vente physique par la vente en ligne et le click & collect',
  'Marques françaises et créateurs voulant vendre en direct sans céder une part importante de leur marge aux places de marché',
  'Grossistes, négoces et PME B2B souhaitant proposer un catalogue à tarifs professionnels, commande rapide ou réassort client',
  'Boutiques existantes ralenties par une solution lourde ou souhaitant synchroniser stocks, transporteurs et comptabilité',
 ],
 'inc' => [
  ['Catalogue structuré et fiches produits SEO', 'Arborescence claire par catégories, filtres rapides, variantes, photos WebP légères et données structurées Product (prix, disponibilité) pour Google.'],
  ['Paiement sécurisé 3D Secure & portefeuilles mobiles', 'Encaissement carte bancaire, Apple Pay, Google Pay ou virement via Stripe, PayPlug ou le contrat monétique de votre banque.'],
  ['Règles de livraison et click & collect', 'Calcul automatique des frais de port par poids, montant ou zone, points relais, suivi d’expédition et retrait gratuit en boutique.'],
  ['Gestion autonome des commandes et stocks', 'Tableau de bord de préparation, génération des bons et factures, alertes de seuil de stock, codes promotionnels et e-mails transactionnels.'],
  ['Conformité juridique et RGPD e-commerce', 'Intégration de vos CGV, mentions obligatoires avant paiement, gestion du droit de rétractation et protection des données acheteurs.'],
  ['Propriété complète et prise en main incluse', 'Accès administrateur complets, propriété intégrale du code et session de formation pratique pour gérer catalogue et promotions en autonomie.'],
 ],
 'how' => [
  ['Cadrage catalogue, paiement et logistique', 'Analyse de vos gammes produits, de vos transporteurs, de vos taux de TVA et du parcours d’achat cible sur smartphone et ordinateur.'],
  ['Maquettes UX e-commerce et fiches types', 'Validation visuelle de l’accueil, des pages catégories, de la fiche produit et du tunnel de commande en trois étapes claires.'],
  ['Développement, import initial et connecteurs', 'Intégration technique, configuration monétique et transporteurs, import structuré de vos premières références et paramétrage des e-mails clients.'],
  ['Tests de bout en bout et ouverture des ventes', 'Commandes tests réelles (paiement, remboursement, stock, factures), contrôle SEO et mise en production. Délais indicatifs : 3 à 4 semaines (Démarrage), 5 à 7 semaines (Complète) ou 8 à 12 semaines (Avancée).'],
 ],
 'tech_section' => [
  'h2'   => 'Socle technique e-commerce : performance mobile, sécurité bancaire et connecteurs',
  'lead' => 'Sur mobile, un tunnel de commande lent ou instable provoque immédiatement des abandons de panier : nous privilégions la robustesse et la sobriété.',
  'items' => [
   ['Architecture PHP / Symfony ou socle dédié maîtrisé', 'Pages catégories et fiches produits servies rapidement, recherche interne réactive et absence de surcouche publicitaire ou de scripts intrusifs.'],
   ['Passerelles de paiement certifiées PCI-DSS', 'Aucune donnée bancaire sensible ne transite sur votre serveur : l’authentification forte 3D Secure est gérée par le prestataire agréé à votre nom.'],
   ['API REST pour stocks, ERP et transporteurs', 'Synchronisation fiable des quantités disponibles, étiquettes transporteurs (Colissimo, Mondial Relay, Chronopost) et exports comptables propres.'],
   ['Balisage Schema.org Product & BreadcrumbList', 'Affichage enrichi de la structure de votre catalogue dans les résultats de recherche et gestion propre des URLs canoniques à facettes.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Tarifs e-commerce annoncés, simulateur et démonstrateurs',
  'paragraphs' => [
   'Nos trois formules e-commerce détaillées sur la page <a href="/tarifs#shop">Tarifs</a> permettent d’adapter l’investissement à la maturité de votre catalogue : <strong>1 900 € HT</strong> pour l’offre Démarrage (jusqu’à 50 produits en 3 à 4 semaines), <strong>3 900 € HT</strong> pour l’offre Complète (catalogue illimité, livraisons avancées et codes promo en 5 à 7 semaines) et <strong>6 900 € HT</strong> pour l’offre Avancée (8 à 12 semaines avec connexion à votre logiciel de gestion et parcours sur mesure).',
   'Avant tout engagement, estimez votre projet sur notre <a href="/simulateur?service=shop">simulateur de budget e-commerce</a> ou testez notre <a href="/demo-ia">démonstration d’assistant IA</a> pour voir comment un conseiller conversationnel peut guider vos acheteurs sur les tailles, délais de livraison ou disponibilités.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants',
    'title' => 'Application web de gestion des commandes et des marges',
    'desc'  => 'Prototype illustrant la synchronisation temps réel des commandes, des stocks matières et le suivi quotidien du panier moyen.',
   ],
  ],
 ],
 'faq' => [
  ['Combien de produits puis-je intégrer dans ma boutique en ligne ?', 'La formule Démarrage (dès 1 900 € HT) est dimensionnée jusqu’à 50 produits pour lancer rapidement une gamme ciblée. Dès la formule Complète (dès 3 900 € HT), le nombre de catégories, produits et déclinaisons est illimité.'],
  ['Quels frais bancaires faut-il prévoir en plus de la création du site ?', 'Prime Vision Solutions ne prélève aucune commission sur vos ventes. Seuls s’appliquent les frais de transaction du prestataire de paiement choisi avec vous (votre banque en contrat VAD ou une solution comme Stripe / PayPlug), directement versés sur votre compte professionnel.'],
  ['Puis-je proposer à la fois l’expédition à domicile et le retrait en magasin ?', 'Oui. Nous paramétrons le click & collect gratuit ou sur créneau horaire en parallèle de la livraison à domicile et en point relais, avec notification automatique au client dès que sa commande est prête.'],
  ['Est-il possible de relier la boutique à notre logiciel de caisse, de stock ou d’ERP ?', 'Oui, c’est précisément l’objet de l’offre Avancée (dès 6 900 € HT). Lors du cadrage, nous vérifions l’API ou les flux d’échange (CSV/XML/webhooks) de votre logiciel actuel afin d’éviter les doubles saisies et les ventes hors stock.'],
  ['Serai-je autonome pour modifier mes prix, lancer des soldes ou ajouter un produit ?', 'Totalement. L’interface d’administration vous permet en quelques clics de créer une fiche produit, ajuster un stock, programmer une remise ou exporter vos factures, avec une formation incluse à la livraison.'],
  ['Comment attirer les premiers acheteurs une fois la boutique ouverte ?', 'Nous livrons toutes les fondations SEO (catégories ciblées, fiches produits optimisées, vitesse mobile, flux structuré) pour capter la demande sur Google, et nous pouvons préparer le suivi de conversions si vous souhaitez activer des campagnes d’acquisition.'],
 ],
 'rel' => ['web', 'maint', 'ai'],
],

'app' => [
 'title'  => 'Application web et logiciel métier sur mesure | Prime Vision',
 'desc'   => 'Application web sur mesure pour PME : remplacez vos tableurs par un logiciel métier fiable, code source livré, dès {prix} HT. Devis écrit gratuit.',
 'h1'     => 'Développement d’application web sur mesure et logiciel métier pour PME',
 'h2'     => 'Pourquoi remplacer vos tableurs par une application web sur mesure',
 'imgAlt' => 'Écran d’application web sur mesure et logiciel métier avec tableau de bord PME',
 'intro'  => [
  'Quand le suivi de vos dossiers, devis, chantiers, plannings ou interventions repose sur dix fichiers Excel partagés et des chaînes d’e-mails, chaque croissance d’effectif multiplie les oublis et les ressaisies. Le développement d’une application web sur mesure réunit vos équipes, vos partenaires et vos clients autour d’un outil unique calqué sur votre organisation réelle.',
  'Accessible depuis n’importe quel navigateur sécurisé sur ordinateur, tablette ou smartphone, sans installation sur les postes, votre logiciel métier automatise vos calculs, trace chaque étape d’un dossier et affiche en direct vos indicateurs opérationnels. Contrairement aux progiciels rigides facturés à l’utilisateur, vous ne payez pas de licences mensuelles par collaborateur.',
  'Pour avancer en maîtrise totale du risque et du budget, nous recommandons souvent de démarrer par un prototype cliquable accompagné d’un premier module fonctionnel en 3 à 5 semaines. Dès cette première brique, 100 % du code source documenté et de la base de données vous appartiennent.',
 ],
 'who' => [
  'PME de services, bureaux d’études, cabinets et entreprises du bâtiment pilotant encore leurs opérations sur des tableurs fragiles',
  'Dirigeants souhaitant ouvrir un portail client ou extranet fournisseur sécurisé (dépôt de pièces, signatures, suivi d’avancement, factures)',
  'Équipes opérationnelles contraintes de ressaisir les mêmes données entre CRM, facturation, planning et messagerie',
  'Entreprises souhaitant transformer leur savoir-faire interne en plateforme SaaS B2B propriétaire et évolutive',
 ],
 'inc' => [
  ['Outils métiers et portails extranet', 'Interfaces rapides conçues pour vos gestes métiers quotidiens, utilisables au bureau comme en déplacement sur tablette ou mobile.'],
  ['Gestion fine des comptes et habilitations', 'Authentification forte, séparation stricte des rôles (direction, opérationnels, comptabilité, clients externes) et journalisation des actions sensibles.'],
  ['Tableaux de bord et alertes opérationnelles', 'Vue synthétique des dossiers en attente, échéances, marges par affaire et génération automatique de documents PDF (devis, bons, rapports).'],
  ['Connexions API avec votre écosystème', 'Synchronisation bidirectionnelle avec votre CRM, outil comptable, signature électronique, messagerie transactionnelle ou ERP.'],
  ['Sécurité applicative dès la conception', 'Requêtes SQL préparées, protection CSRF/XSS, contrôle strict des téléversements de fichiers et hébergement conforme au RGPD.'],
  ['Code source documenté et réversibilité totale', 'Livraison du dépôt Git, du schéma de base de données, de la documentation d’exploitation et formation complète de vos référents.'],
 ],
 'how' => [
  ['Atelier métier et maquettes cliquables', 'Cartographie de vos processus actuels, élimination des étapes inutiles et validation interactive de chaque écran avec vos futurs utilisateurs.'],
  ['Livraison du Prototype ou MVP (3 à 5 semaines)', 'Mise en route du socle d’authentification et du module prioritaire afin de confronter l’outil au terrain très tôt.'],
  ['Développement itératif par lots validés', 'Construction progressive des modules complémentaires, connecteurs API et tableaux de bord avec démonstration régulière sur environnement de préproduction.'],
  ['Recette, migration des données et déploiement', 'Import propre de vos historiques Excel/CSV, tests de sécurité, formation des équipes et mise en production accompagnée. Délais indicatifs : 2 à 4 mois (Application complète) ou 4 à 6 mois (Plateforme).'],
 ],
 'tech_section' => [
  'h2'   => 'Stack d’ingénierie logicielle maîtrisée par notre équipe',
  'lead' => 'Nous sélectionnons des technologies industrielles pérennes, largement répandues sur le marché, afin de garantir performance et maintenabilité à long terme.',
  'items' => [
   ['Back-end PHP 8 / Symfony ou Java / Spring Boot', 'Deux socles robustes, typés et éprouvés pour structurer des règles de gestion complexes, des files de traitement asynchrones et des API REST durables.'],
   ['Front-end Angular / TypeScript ou interfaces serveur légères', 'Angular excelle sur les écrans métiers riches (tableaux filtrables, plannings interactifs, formulaires multi-étapes), tandis qu’un rendu serveur sobre accélère les portails extranet.'],
   ['Bases relationnelles PostgreSQL & MySQL', 'Intégrité transactionnelle stricte de vos données financières et métiers, indexation optimisée et sauvegardes automatisées chiffrées.'],
   ['Docker, tests automatisés & déploiement continu', 'Environnements reproductibles, contrôle qualité avant chaque mise en ligne et zéro coupure de service pendant les mises à jour.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Repères budgétaires, simulateur et prototypes d’applications métiers',
  'paragraphs' => [
   'Comme affiché sur notre page <a href="/tarifs#app">Tarifs</a>, nos développements sur mesure s’organisent en trois paliers lisibles : <strong>2 900 € HT</strong> pour l’offre Prototype (3 à 5 semaines : cadrage, maquettes cliquables, premier module fonctionnel et code livré), <strong>7 900 € HT</strong> pour l’offre Application (2 à 4 mois : application complète avec rôles et tableau de bord) et <strong>14 900 € HT</strong> pour l’offre Plateforme (4 à 6 mois : architecture multi-modules, intégrations tierces et formation des équipes).',
   'Chiffrez un premier périmètre sur notre <a href="/simulateur?service=app">simulateur d’application sur mesure</a> ou échangez directement avec nous via la page <a href="/contact?service=app">contact</a> pour découper votre projet en lots rentables dès le premier trimestre.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants',
    'title' => 'Application web de gestion opérationnelle pour restaurants',
    'desc'  => 'Démonstrateur métier réunissant plan de salle interactif, réservations, écran cuisine en temps réel et suivi des coûts matières.',
   ],
   [
    'url'   => '/realisations/refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux',
    'title' => 'Plateforme de gestion et agenda multi-praticiens pour cabinets médicaux',
    'desc'  => 'Prototype illustrant la simplification d’un outil quotidien dense : planning lisible, parcours secrétariat accéléré et composants accessibles.',
   ],
  ],
 ],
 'faq' => [
  ['Comment éviter l’effet tunnel sur un développement de logiciel métier ?', 'Nous refusons les cahiers des charges figés pendant six mois sans visibilité. Chaque projet démarre par des maquettes cliquables validées par vos équipes, suivies de livraisons fonctionnelles toutes les deux à trois semaines sur un serveur de test accessible en direct.'],
  ['Faut-il payer un abonnement par utilisateur une fois l’application livrée ?', 'Non. Contrairement aux logiciels SaaS facturés par siège, votre application vous appartient : que vous soyez 5, 25 ou 150 utilisateurs internes ou clients invités, aucun surcoût de licence ne s’applique.'],
  ['Pouvez-vous reprendre et importer nos fichiers Excel historiques ?', 'Oui. Lors de la mise en production, nous écrivons des scripts d’import et de dédoublonnage pour migrer proprement vos clients, dossiers et historiques sans repartir d’une page blanche.'],
  ['Comment sont protégées nos données confidentielles ?', 'L’application intègre le chiffrement TLS, le hachage fort des mots de passe, le cloisonnement des droits par rôle, la protection contre les injections et des sauvegardes externalisées quotidiennes sur hébergement européen conforme au RGPD.'],
  ['Une autre équipe informatique pourra-t-elle faire évoluer le code plus tard ?', 'Oui. Parce que nous développons sur des frameworks standards (Symfony, Spring Boot, Angular, SQL) avec un code structuré et documenté, n’importe quel développeur qualifié peut reprendre ou compléter l’application.'],
  ['Quelle différence entre une application web responsive et une application mobile sur les stores ?', 'Une application web sur mesure fonctionne instantanément sur ordinateur, tablette et smartphone via le navigateur, sans validation Apple/Google. Si vos équipes ont besoin d’un mode hors-ligne complet en zone blanche ou de notifications push natives, nous pouvons la compléter par une application mobile dédiée.'],
 ],
 'rel' => ['ux', 'ai', 'maint'],
],

'mobile' => [
 'title'  => 'Création d’application mobile iOS et Android | Prime Vision',
 'desc'   => 'Création d’application mobile iOS et Android en Flutter ou React Native : mode hors-ligne, API et publication sur les stores. Simulez votre budget.',
 'h1'     => 'Création d’application mobile iOS et Android sur mesure pour entreprise',
 'h2'     => 'Réussir votre création application mobile sur iPhone et Android à budget maîtrisé',
 'imgAlt' => 'Écrans de création application mobile iOS et Android cross-plateforme pour PME',
 'intro'  => [
  'Engager une création application mobile répond à deux besoins concrets pour une PME : offrir à vos clients un parcours instantané dans leur poche (réservation, commande, fidélité, suivi de dossier avec notifications push) ou équiper vos équipes terrain d’un outil métier fiable capable de fonctionner même sans réseau mobile.',
  'Pour éviter de financer et maintenir deux projets séparés, nous privilégions chaque fois que pertinent le développement cross-plateforme moderne (Flutter ou React Native), qui compile une base de code unique vers iOS et Android tout en conservant une fluidité native, ou le développement natif Swift / Kotlin lorsque des fonctions matérielles pointues l’exigent.',
  'Un interlocuteur unique coordonne l’ensemble de la chaîne : maquettes UX mobiles interactives, développement de l’application, API serveur sécurisée, back-office web d’administration et accompagnement complet jusqu’à la validation officielle sur l’Apple App Store et le Google Play Store, ouverts directement au nom de votre entreprise.',
 ],
 'who' => [
  'Enseignes de services, commerces, centres automobiles et réseaux souhaitant fidéliser leurs clients avec prise de rendez-vous et notifications push',
  'Entreprises du bâtiment, de la maintenance, du transport ou de l’audit équipant leurs techniciens d’un outil terrain (photos, scan QR, signature, mode hors-ligne)',
  'PME souhaitant prolonger leur application web ou leur ERP existant par un compagnon mobile simple et rapide pour leurs collaborateurs ou clients',
  'Porteurs de projet B2B ou B2C lançant un premier produit mobile (MVP iOS & Android) avec une architecture prête à monter en charge',
 ],
 'inc' => [
  ['Socle iOS & Android mutualisé ou natif', 'Un seul code maintenable avec Flutter ou React Native pour réduire coûts et délais, ou Swift / Kotlin pour les besoins matériels spécifiques.'],
  ['Fonctionnalités smartphone & mode hors-ligne', 'Notifications push ciblées, biométrie Face ID / Touch ID, appareil photo, scan code-barres/QR, GPS, Apple Pay / Google Pay et stockage local chiffré hors réseau.'],
  ['API REST sécurisée et back-office web', 'Serveur métier robuste pour administrer les comptes, contenus, plannings et statistiques, relié par API à vos logiciels internes.'],
  ['Tests sur terminaux réels (TestFlight & Google Play)', 'Versions intermédiaires installables en un clic sur vos iPhone et smartphones Android pour valider chaque parcours en situation réelle.'],
  ['Publication accompagnée sur App Store & Google Play', 'Constitution des dossiers développeur à votre nom, captures réglementaires, fiches stores, règles de confidentialité Apple/Google et suivi de revue.'],
  ['Propriété totale du code et des comptes stores', 'Remise intégrale du code mobile, du code serveur et propriété directe de vos comptes éditeur Apple et Google.'],
 ],
 'how' => [
  ['Cadrage fonctionnel et prototype mobile cliquable', 'Sélection des fonctionnalités essentielles, arbitrage cross-plateforme ou natif et test du parcours complet sur écran de smartphone avant développement.'],
  ['Architecture API et développement des écrans', 'Création parallèle du serveur sécurisé et des interfaces mobiles avec gestion des états de chargement, des erreurs réseau et de la synchronisation.'],
  ['Campagne d’essais terrain (bêta privée)', 'Diffusion via Apple TestFlight et la piste interne Google Play auprès de vos équipes pilotes pour affiner l’ergonomie et la consommation batterie.'],
  ['Homologation sur les stores et suivi évolutif', 'Soumission officielle, accompagnement lors des contrôles Apple/Google et surveillance post-lancement. Délais indicatifs : 4 à 6 semaines (MVP Cross-plateforme), 2 à 3 mois (Application Complète) ou 3 à 5 mois (Écosystème Natif / Avancé).'],
 ],
 'tech_section' => [
  'h2'   => 'Pourquoi Flutter, React Native ou le natif selon votre usage métier',
  'lead' => 'Nous choisissons la technologie mobile en fonction de vos contraintes matérielles, de votre calendrier et du coût de possession dans la durée.',
  'items' => [
   ['Flutter & React Native (cross-plateforme)', 'Idéaux pour la majorité des applications clients et métiers : un rendu fluide à 60/120 images par seconde sur iOS et Android avec une seule base de code à faire évoluer.'],
   ['Swift (iOS) & Kotlin (Android)', 'Retenus lorsque l’application exploite intensivement le Bluetooth basse consommation (BLE), des capteurs industriels spécifiques ou du traitement média bas niveau.'],
   ['Base locale chiffrée & synchronisation différée', 'Permet à un technicien en sous-sol ou en zone blanche de consulter sa tournée, prendre des photos et faire signer un bon qui se synchronise automatiquement au retour de la 4G/5G.'],
   ['API Symfony / Spring Boot & authentification JWT', 'Échanges chiffrés, jetons d’accès à durée maîtrisée et compatibilité durable avec plusieurs versions d’iOS et d’Android.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Grille tarifaire mobile, simulateur interactif et démonstrateurs',
  'paragraphs' => [
   'Consultez nos trois paliers publics sur <a href="/tarifs#mobile">la page Tarifs</a> : <strong>3 900 € HT</strong> pour un MVP Cross-plateforme (4 à 6 semaines, jusqu’à 8 écrans clés iOS & Android, comptes utilisateurs et accompagnement publication), <strong>7 900 € HT</strong> pour une Application Complète (2 à 3 mois avec push, mode hors-ligne, API dédiée, back-office et fonctions caméra/GPS/paiement) et <strong>14 900 € HT</strong> pour un Écosystème Natif ou Avancé (3 à 5 mois avec synchronisation ERP/CRM temps réel et tests automatisés).',
   'Testez gratuitement vos options en direct sur notre <a href="/simulateur-mobile">simulateur visuel d’application mobile iOS & Android</a> ou comparez votre enveloppe globale sur le <a href="/simulateur?service=mobile">simulateur multi-projets</a> avant de demander un devis écrit.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile',
    'title' => 'Parcours mobile 24h/24 de prise de rendez-vous et qualification atelier',
    'desc'  => 'Démonstrateur illustrant une interface mobile fluide pour qualifier un besoin véhicule, choisir un créneau et alimenter le planning équipe.',
   ],
  ],
 ],
 'faq' => [
  ['Faut-il choisir Flutter / React Native ou un développement natif séparé ?', 'Pour la majorité des projets de TPE et PME (réservation, portail client, tournée terrain, e-commerce mobile), Flutter ou React Native offrent une excellente réactivité sur iPhone et Android sans financer deux codes distincts. Le natif pur est réservé aux usages matériels très particuliers.'],
  ['Quels sont les frais demandés par Apple et Google pour publier sur les stores ?', 'Apple facture son programme développeur environ 99 $/an et Google Play demande 25 $ à l’ouverture. Nous vous guidons pour créer ces comptes au nom de votre société afin que vos fiches stores vous appartiennent.'],
  ['Comment gérez-vous la validation parfois stricte de l’Apple App Store ?', 'Nous intégrons dès la conception les règles Apple Review : suppression de compte intégrée, transparence des permissions (caméra, GPS, push), valeur fonctionnelle réelle et politique de confidentialité conforme.'],
  ['L’application fonctionne-t-elle vraiment sans réseau internet ?', 'Oui, lorsque prévu au périmètre (dès l’offre Application Complète) : formulaires, signatures et photos sont stockés localement de façon chiffrée puis synchronisés dès le retour du réseau.'],
  ['Devrons-nous mettre à jour l’application à chaque nouvelle version d’iOS ou d’Android ?', 'Apple et Google relèvent chaque année le niveau minimal de leurs SDK : une maintenance préventive ponctuelle ou mensuelle garde vos certificats et dépendances compatibles.'],
  ['Peut-on distribuer une application uniquement à nos salariés sans la rendre publique ?', 'Oui, via Apple Business Manager ou Google Play privé afin que seuls vos collaborateurs autorisés puissent l’installer.'],
 ],
 'rel' => ['ux', 'app', 'data'],
],

'ai' => [
 'title'  => 'Chatbot IA pour entreprise et automatisation | Prime Vision',
 'desc'   => 'Chatbot IA pour entreprise qui s’appuie sur vos documents, et automatisation de vos tâches répétitives, dès {prix} HT. Testez la démo ou demandez un devis.',
 'h1'     => 'Chatbot IA pour entreprise et automatisation des processus métiers',
 'h2'     => 'Comment un chatbot IA d’entreprise qualifie vos prospects sans inventer de réponses',
 'imgAlt' => 'Architecture d’un chatbot IA pour entreprise et automatisation des flux métiers d’une PME',
 'intro'  => [
  'Déployer un chatbot IA utile pour votre entreprise ne consiste pas à brancher un robot bavard générique sur votre page d’accueil : l’enjeu est de répondre instantanément 24h/24 aux questions récurrentes de vos visiteurs à partir de vos seules informations vérifiées, de qualifier proprement chaque demande de devis ou de rendez-vous et de transmettre une fiche claire à votre équipe.',
  'En parallèle de l’accueil conversationnel, nous automatisons les tâches administratives répétitives qui grignotent les journées de vos collaborateurs : recopie de formulaires dans votre CRM, tri et routage de demandes entrantes, génération de pré-devis, relances courtoises ou synchronisation entre votre site, votre agenda et votre facturation.',
  'Chaque assistant conçu par Prime Vision Solutions repose sur des garde-fous stricts : ancrage documentaire (RAG) limité à votre base métier validée, interdiction de promettre un prix ferme ou un engagement juridique hors règles, respect du RGPD et passage de relais immédiat vers un interlocuteur humain dès qu’une situation demande du discernement.',
 ],
 'who' => [
  'Entreprises de services, garages, agences immobilières ou sociétés de rénovation sollicitées en continu sur leurs zones, délais et fourchettes de prix',
  'Cabinets, cliniques, centres techniques et commerces sur rendez-vous voulant capter et pré-qualifier les demandes le soir et le week-end',
  'Boutiques en ligne et PME B2B souhaitant guider leurs clients sur le choix d’une référence, la compatibilité d’une pièce ou le suivi de commande',
  'Équipes administratives et commerciales voulant supprimer les doubles saisies entre formulaires web, boîte e-mail, tableurs, CRM et facturation',
 ],
 'inc' => [
  ['Chatbot IA intégré sur mesure à votre site', 'Widget léger aux couleurs de votre marque, respectueux de la vitesse de vos pages et entraîné sur votre FAQ et vos pages métiers validées.'],
  ['Ancrage documentaire sécurisé (RAG métier)', 'Connexion maîtrisée à vos fiches prestations, grilles tarifaires publiques, notices techniques ou conditions d’intervention mises à jour facilement.'],
  ['Qualification de prospects et prise de rendez-vous', 'Collecte structurée du besoin (code postal, typologie, urgence, coordonnées) et création directe de la fiche contact ou du créneau agenda.'],
  ['Automatisation inter-logiciels et alertes', 'Orchestration fiable par API et webhooks entre votre site, votre CRM, votre messagerie, vos feuilles de suivi et vos outils métiers.'],
  ['Garde-fous anti-hallucination et relais humain', 'Règles strictes interdisant toute invention hors périmètre, journal complet des échanges consultable et escalade en un clic vers votre équipe.'],
  ['Conformité RGPD et maîtrise des coûts d’usage', 'Minimisation des données personnelles collectées, information claire de l’utilisateur, durée de rétention paramétrée et plafonnement de consommation API.'],
 ],
 'how' => [
  ['Audit des sollicitations et des pertes de temps', 'Analyse de vos questions clients les plus fréquentes et des saisies manuelles répétitives pour cibler un retour concret dès le premier mois.'],
  ['Structuration de la base de connaissances et garde-fous', 'Préparation de vos contenus de référence, écriture des consignes métiers strictes et définition des critères de transfert vers un collaborateur.'],
  ['Intégration technique, connecteurs et tests contradictoires', 'Connexion au site et à vos outils (CRM, e-mail, agenda), puis campagne de tests sur des questions pièges pour vérifier la fiabilité des réponses.'],
  ['Mise en ligne progressive et affinement', 'Ouverture avec suivi des premières conversations réelles afin d’enrichir les réponses manquantes. Délais indicatifs : 1 à 2 semaines (Chatbot), 3 à 5 semaines (Assistant connecté) ou 2 à 6 semaines (Automatisation).'],
 ],
 'tech_section' => [
  'h2'   => 'Architecture technique IA : ancrage RAG, webhooks sécurisés et sobriété',
  'lead' => 'Une intégration IA professionnelle sépare toujours la logique métier déterministe du modèle de langage afin de garder un contrôle total.',
  'items' => [
   ['Recherche documentaire contrôlée (RAG)', 'Avant de formuler une réponse, le serveur extrait uniquement les passages pertinents de votre documentation validée : si l’information n’y figure pas, l’assistant le dit honnêtement et propose un rappel.'],
   ['Passerelle serveur PHP / Symfony ou Python', 'Vos clés API ne sont jamais exposées dans le navigateur ; le serveur applique limitation de débit, filtrage anti-abus et journalisation sécurisée.'],
   ['Connecteurs API REST & Webhooks', 'Dialogue direct et traçable avec vos outils existants (CRM, calendriers, ERP, messagerie) avec reprise sur erreur et alertes en cas d’anomalie.'],
   ['Widget JavaScript natif ultra-léger', 'Chargé sans bloquer le rendu initial ni alourdir votre score mobile, dans le strict respect de la politique Content-Security-Policy du site.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Tarifs IA transparents, démo interactive et prototype métier',
  'paragraphs' => [
   'Retrouvez nos trois formules sur <a href="/tarifs#ai">notre grille tarifaire</a> : <strong>990 € HT</strong> pour l’offre Chatbot (1 à 2 semaines : réponses aux questions fréquentes intégrées à votre site avec historique), <strong>2 490 € HT</strong> pour l’offre Assistant connecté (3 à 5 semaines : connecté à vos documents et outils, qualification de devis, prise de rendez-vous et relais humain) et <strong>1 500 € HT</strong> pour l’offre Automatisation (2 à 6 semaines : connexion entre vos logiciels et suppression de tâches répétitives).',
   'Manipulez dès maintenant quatre scénarios concrets sur notre <a href="/demo-ia">démonstration interactive de chatbots métiers</a> ou chiffrez votre projet en ligne via le <a href="/simulateur?service=ai">simulateur de budget IA</a>.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile',
    'title' => 'Chatbot IA et routage automatique des demandes pour un centre automobile',
    'desc'  => 'Prototype illustrant la qualification 24h/24 d’une demande atelier (révision, pneumatiques, carrosserie) et le pré-remplissage structuré de la fiche véhicule.',
   ],
  ],
 ],
 'faq' => [
  ['Comment empêcher le chatbot IA d’inventer un tarif ou une promesse commerciale ?', 'Le modèle ne répond jamais librement : il s’appuie uniquement sur les fiches validées avec vous. Hors grille publique, l’assistant recueille le besoin et transmet la demande à votre équipe sans engager de montant arbitraire.'],
  ['Quelle est la différence entre les offres Chatbot (990 € HT) et Assistant connecté (2 490 € HT) ?', 'L’offre Chatbot répond sur votre site aux questions fréquentes avec historique. L’offre Assistant connecté interroge une base documentaire métier plus riche et crée fiches CRM, notifications ou propositions de créneaux.'],
  ['Quels coûts mensuels prévoir après la mise en place d’un chatbot IA ?', 'La consommation des modèles d’IA est facturée à l’usage réel des échanges et reste très modeste à l’échelle du trafic d’une TPE ou PME ; nous estimons et plafonnons ce budget dès le devis.'],
  ['L’utilisation d’un chatbot IA sur mon site est-elle conforme au RGPD ?', 'Oui : information claire de l’utilisateur, minimisation des coordonnées collectées, refus de l’entraînement public sur vos données et purge automatique des conversations selon la durée retenue.'],
  ['Peut-on automatiser des tâches internes sans afficher de chatbot sur notre site ?', 'Oui. L’offre Automatisation (dès 1 500 € HT) agit en coulisses pour synchroniser vos logiciels, trier les demandes entrantes ou déclencher des alertes sans interface publique.'],
  ['Puis-je mettre à jour moi-même les réponses lorsque nos horaires ou prestations évoluent ?', 'Oui. Nous prévoyons une base de connaissances simple à actualiser et un historique des questions posées pour repérer les nouveaux sujets utiles.'],
 ],
 'rel' => ['web', 'app', 'maint'],
],

'data' => [
 'title'  => 'Tableaux de bord BI et data pour PME | Prime Vision',
 'desc'   => 'Tableau de bord BI pour PME connecté à vos logiciels : pipelines ETL, entrepôt de données et indicateurs à jour en continu. Demandez votre devis gratuit.',
 'h1'     => 'Tableau de bord BI pour PME, intégration de données et Data Science',
 'h2'     => 'Piloter votre activité en direct grâce à un tableau de bord BI fiable pour votre PME',
 'imgAlt' => 'Interface d’un tableau de bord BI pour PME, pipeline ETL et indicateurs décisionnels',
 'intro'  => [
  'Dans beaucoup d’entreprises, construire les chiffres du mois exige encore d’exporter à la main les données du CRM, de la facturation, de la boutique en ligne et des plannings dans de lourds fichiers Excel qui finissent par se contredire. Mettre en place un tableau de bord BI automatisé permet à la direction et aux équipes de lire chaque matin les mêmes indicateurs vérifiés, sans ressaisie.',
  'Notre équipe intervient sur toute la chaîne de valeur de la donnée : extraction et nettoyage automatique depuis vos logiciels existants (pipelines ETL et API), structuration dans un entrepôt centralisé propre (Data Warehouse SQL), restitution visuelle claire par métier et, lorsque votre historique s’y prête, modèles prédictifs de Data Science.',
  'Notre approche reste résolument pragmatique : pas d’usine à gaz surdimensionnée, mais des indicateurs directement reliés à vos décisions quotidiennes (marge nette par prestation ou par canal, trésorerie prévisionnelle, rotation des stocks, taux de transformation commercial, suivi de production) dont vous conservez l’entière propriété technique.',
 ],
 'who' => [
  'Dirigeants de PME, directeurs financiers et responsables commerciaux voulant suivre chiffre d’affaires, marge, encours et pipeline en temps réel',
  'Entreprises e-commerce, de négoce ou de logistique souhaitant réconcilier automatiquement commandes, stocks, achats fournisseurs et transporteurs',
  'Structures multi-sites ou multi-équipes perdant chaque semaine plusieurs heures à consolider manuellement des tableaux de reporting',
  'Sociétés disposant de plusieurs années d’historique et voulant anticiper leurs ventes saisonnières, leurs ruptures de stock ou le risque d’attrition client',
 ],
 'inc' => [
  ['Audit des sources et nettoyage des données', 'Cartographie de vos logiciels (CRM, ERP, comptabilité, e-commerce, tableurs), détection des doublons ou anomalies et règles d’harmonisation.'],
  ['Pipelines d’intégration automatisés (ETL / API)', 'Collecte planifiée ou temps réel de vos flux métiers avec journal d’exécution, reprise automatique et alertes en cas d’écart anormal.'],
  ['Entrepôt de données centralisé (Data Warehouse)', 'Modèle relationnel SQL documenté, rapide à interroger, hébergé en Europe dans le strict respect du RGPD et cloisonné par profil d’accès.'],
  ['Tableaux de bord décisionnels clairs', 'Vues synthétiques adaptées à la direction, aux ventes et aux opérations, consultables sur ordinateur et mobile avec filtres par période, agence ou gamme.'],
  ['Modèles prédictifs et Data Science appliquée', 'Prévision de demande, segmentation client RFM, détection d’anomalies tarifaires ou scoring d’opportunités exposés par API dans vos outils.'],
  ['Documentation complète et autonomie', 'Dictionnaire des indicateurs (une formule unique partagée par tous), remise intégrale des scripts et formation de vos référents internes.'],
 ],
 'how' => [
  ['Cadrage des décisions et audit des sources (semaine 1)', 'Définition précise des 8 à 15 indicateurs qui comptent vraiment pour piloter votre entreprise et vérification technique des exports/API disponibles.'],
  ['Construction des flux ETL et du socle central', 'Développement des connecteurs automatisés, nettoyage des historiques et contrôle de cohérence chiffre à chiffre avec votre comptabilité ou votre gestion.'],
  ['Création des tableaux de bord ou modèles prédictifs', 'Mise en forme lisible des vues métiers (Power BI, interface web dédiée ou outil BI open source) et recettage avec les utilisateurs finaux.'],
  ['Mise en production, alertes et transfert', 'Automatisation des rafraîchissements quotidiens ou horaires, documentation des formules et prise en main. Délais indicatifs : 2 à 3 semaines (Audit Data & BI), 4 à 6 semaines (Ingénierie & ETL) ou 6 à 10 semaines (Data Science & IA).'],
 ],
 'tech_section' => [
  'h2'   => 'Technologies Data, ETL et Business Intelligence mises en œuvre',
  'lead' => 'Nous privilégions des briques ouvertes, auditables et faciles à connecter à vos outils métiers actuels sans coûts de licence disproportionnés.',
  'items' => [
   ['SQL avancé, PostgreSQL & MySQL', 'Un entrepôt relationnel bien indexé couvre avec une rapidité remarquable les volumes de données de la quasi-totalité des PME et ETI, à coût d’hébergement maîtrisé.'],
   ['Python (Pandas, Scikit-Learn) & connecteurs API', 'Langage de référence pour transformer des sources hétérogènes, automatiser les contrôles qualité et entraîner des modèles statistiques explicables.'],
   ['Power BI, Metabase ou tableaux de bord web dédiés', 'Nous retenons l’outil de visualisation le mieux adapté à vos licences existantes (écosystème Microsoft 365 ou interface web sur mesure sans frais par lecteur).'],
   ['Gouvernance RGPD, chiffrement & traçabilité', 'Pseudonymisation lorsque les données nominatives ne sont pas nécessaires à l’analyse, accès restreints et traçabilité complète des traitements.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Tarifs Data & BI, simulateur de budget et prototype analytique',
  'paragraphs' => [
   'Nos trois formules affichées sur <a href="/tarifs#data">la page Tarifs</a> permettent d’avancer étape par étape : <strong>1 900 € HT</strong> pour l’offre Audit Data & BI (2 à 3 semaines : structuration, connexion de 1 à 3 sources et premier tableau de bord interactif), <strong>4 500 € HT</strong> pour l’offre Ingénierie & ETL (4 à 6 semaines : pipelines automatisés, Data Warehouse centralisé et alertes qualité) et <strong>8 900 € HT</strong> pour l’offre Data Science & IA (6 à 10 semaines : modèles prédictifs sur mesure connectés par API).',
   'Estimez votre besoin en quelques clics sur notre <a href="/simulateur?service=data">simulateur de projet Data & BI</a> ou décrivez vos logiciels actuels via le <a href="/contact?service=data">formulaire de contact</a> pour un premier cadrage gratuit.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants',
    'title' => 'Tableau de bord analytique de ventes, rotation et coûts matières',
    'desc'  => 'Démonstrateur illustrant la consolidation temps réel des commandes, du ticket moyen et des alertes de réapprovisionnement sur une interface claire.',
   ],
  ],
 ],
 'faq' => [
  ['Faut-il changer nos logiciels actuels pour mettre en place un tableau de bord BI ?', 'Non. L’intérêt d’un pipeline de données est justement de se brancher sur vos outils existants (CRM, facturation, site e-commerce, ERP, fichiers structurés) via leurs API ou exports automatisés, sans bouleverser les habitudes de saisie de vos équipes.'],
  ['À partir de quelle taille d’entreprise la Business Intelligence devient-elle rentable ?', 'Dès qu’un dirigeant ou un responsable passe plusieurs heures chaque semaine à croiser des fichiers Excel pour connaître sa marge réelle, sa trésorerie ou la rentabilité de ses actions commerciales. L’offre Audit Data & BI dès 1 900 € HT amortit rapidement ce temps de consolidation.'],
  ['Comment garantissez-vous que les chiffres affichés tombent juste avec la comptabilité ?', 'Durant la phase de recette, nous réconcilions systématiquement chaque indicateur avec vos états de référence (journaux de ventes, facturation, stocks physiques) et documentons noir sur blanc la règle de calcul exacte (HT/TTC, avoirs, remises, dates de prise en compte).'],
  ['Quelle est la différence concrète entre BI et Data Science ?', 'La Business Intelligence (BI) mesure et explique de façon fiable votre activité passée et présente en temps réel. La Data Science s’appuie sur cet historique propre pour projeter des tendances futures (prévision de ventes, risque de rupture, probabilité de réachat).'],
  ['Où sont stockées les données de notre entreprise ?', 'Dans votre propre environnement cloud européen ou sur un serveur dédié conforme au RGPD dont vous détenez tous les accès. Aucune donnée métier n’est mutualisée avec d’autres entreprises.'],
  ['Devons-nous payer des licences coûteuses pour chaque collaborateur qui consulte les tableaux ?', 'Pas nécessairement. Si vous utilisez déjà Microsoft 365, Power BI s’intègre naturellement ; si vous souhaitez diffuser des indicateurs à de nombreux collaborateurs sans coût par utilisateur, nous pouvons déployer une interface web dédiée ou une brique BI open source sur votre serveur.'],
 ],
 'rel' => ['ai', 'app', 'mobile'],
],

'ux' => [
 'title'  => 'Agence UX/UI : audit, maquettes, prototype | Prime Vision',
 'desc'   => 'Agence UX/UI : parcours utilisateurs, maquettes mobile et desktop, prototype cliquable validé avant de coder, dès {prix} HT. Demandez votre devis gratuit.',
 'h1'     => 'Agence UX/UI : audit ergonomique, maquettes et prototypes cliquables',
 'h2'     => 'Pourquoi faire appel à une agence UX/UI avant de lancer votre développement',
 'imgAlt' => 'Maquettes haute fidélité et prototype cliquable réalisés par notre équipe UX/UI',
 'intro'  => [
  'Faire intervenir une agence UX/UI en amont d’une création ou d’une refonte est le moyen le plus sûr d’éviter les développements coûteux qu’il faut refaire après mise en ligne. En dessinant et en testant chaque parcours sur maquette interactive avant d’écrire une ligne de code, vous validez concrètement ce que verront et comprendront vos clients ou vos équipes.',
  'L’UX (expérience utilisateur) clarifie l’architecture de l’information, raccourcit le nombre de clics vers la prise de contact ou l’action métier et élimine les hésitations sur mobile. L’UI (design d’interface) traduit votre positionnement en écrans lisibles, contrastés, cohérents et accessibles.',
  'Nous accompagnons aussi bien les dirigeants qui veulent cadrer visuellement un futur site ou logiciel métier que les équipes techniques ayant besoin d’un audit ergonomique précis ou d’un design system structuré prêt à intégrer.',
 ],
 'who' => [
  'Dirigeants et porteurs de projet voulant visualiser et tester un prototype cliquable réaliste avant d’engager le budget de développement',
  'PME dont le site vitrine ou e-commerce reçoit des visites mais génère peu de formulaires ou d’achats à cause d’un parcours mobile confus',
  'Éditeurs et équipes métiers souhaitant moderniser un logiciel interne dense afin de réduire les erreurs de saisie et le temps de formation',
  'Équipes de développement internes cherchant des maquettes propres et une bibliothèque de composants documentée à intégrer directement',
 ],
 'inc' => [
  ['Audit ergonomique et parcours actuels', 'Revue méthodique sur mobile et ordinateur des freins à la compréhension, à la réassurance et à la conversion, livrée avec priorités d’action.'],
  ['Arborescence et wireframes fonctionnels', 'Structuration logique des pages ou écrans métiers, hiérarchie de lecture et définition claire des états (vide, chargement, erreur, confirmation).'],
  ['Maquettes haute fidélité mobile & ordinateur', 'Déclinaison graphique sur mesure respectant votre identité, vos contraintes métiers et les usages tactiles sur smartphone.'],
  ['Prototype cliquable interactif', 'Simulation navigable d’écran en écran permettant de tester l’enchaînement réel auprès de vos associés, clients ou collaborateurs.'],
  ['Accessibilité numérique (contrastes WCAG / RGAA)', 'Tailles typographiques confortables, contrastes vérifiés, navigation clavier et repères clairs pour tous vos utilisateurs.'],
  ['Design system et transfert aux développeurs', ' Composants réutilisables (boutons, tableaux, formulaires, modales), grilles d’espacement et spécifications prêtes à coder, livrés en pleine propriété.'],
 ],
 'how' => [
  ['Immersion métier et analyse des usages', 'Compréhension de vos cibles, de leurs contextes d’utilisation (bureau, mobilité, urgence) et des objectifs mesurables de chaque écran.'],
  ['Structuration des flux et wireframes', 'Mise à plat des enchaînements et de la hiérarchie d’information sans distraction graphique afin de valider d’abord l’efficacité du parcours.'],
  ['Design d’interface (UI) et prototype cliquable', 'Application de la direction artistique, création des variantes mobile/desktop et assemblage du prototype interactif commentable.'],
  ['Itérations, recette graphique et livraison des sources', 'Ajustements avec vos retours, préparation des spécifications techniques et remise intégrale des fichiers sources. Délais indicatifs : 1 semaine (Audit), 2 à 4 semaines (Maquettes) ou 4 à 6 semaines (Design system).'],
 ],
 'tech_section' => [
  'h2'   => 'Méthodologie de conception orientée performance web et intégration propre',
  'lead' => 'Parce que nos designers travaillent au quotidien avec nos développeurs front-end et back-end, chaque maquette est pensée pour être rapide et réaliste à coder.',
  'items' => [
   ['Approche Mobile-First & grilles fluides', 'Nous concevons d’abord pour les écrans contraints des smartphones, là où se joue la majorité des premières visites, avant d’enrichir l’affichage grand écran.'],
   ['Variables de design (Design Tokens) prêtes pour CSS / Angular', 'Couleurs, échelles typographiques, rayons et espacements normalisés se traduisent directement en variables CSS propres sans approximations visuelles.'],
   ['Critères d’accessibilité WCAG AA dès la maquette', 'Vérification systématique des ratios de contraste, des zones de clic minimales (44 px) et des libellés explicites de formulaires.'],
   ['Sobriété et respect des Core Web Vitals', 'Choix typographiques maîtrisés, iconographie vectorielle SVG légère et mise en page stable qui préserve la vitesse réelle du futur site.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Tarifs UX/UI clairs, configurateur visuel et prototypes réalisés',
  'paragraphs' => [
   'Nos prestations UX/UI sont affichées en toute transparence sur <a href="/tarifs#ux">la page Tarifs</a> : <strong>690 € HT</strong> pour l’offre Audit (1 semaine : analyse de votre site ou application, liste d’améliorations classées et restitution commentée), <strong>1 900 € HT</strong> pour l’offre Maquettes (2 à 4 semaines : parcours, maquettes mobile/ordinateur, prototype cliquable et charte de base) et <strong>3 900 € HT</strong> pour l’offre Design system (4 à 6 semaines : bibliothèque complète de composants, documentation développeurs et accompagnement à l’intégration).',
   'Explorez dès maintenant différentes ambiances graphiques dans notre <a href="/configurateur-style">configurateur de style en direct</a> ou estimez votre projet sur le <a href="/simulateur?service=ux">simulateur de budget UX/UI</a>.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux',
    'title' => 'Refonte UX/UI d’une plateforme de gestion pour cabinets médicaux',
    'desc'  => 'Prototype illustrant un agenda multi-praticiens apaisé, la réduction du nombre de clics au secrétariat et une bibliothèque de composants WCAG AA.',
   ],
   [
    'url'   => '/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture',
    'title' => 'Direction artistique éditoriale pour un cabinet d’architecture',
    'desc'  => 'Démonstrateur mettant en valeur hiérarchie typographique, galerie grand format sans saut visuel et parcours de contact structuré.',
   ],
  ],
 ],
 'faq' => [
  ['Quelle est la différence entre l’UX design et l’UI design ?', 'L’UX (User Experience) s’attache à la logique du parcours : trouver une information sans chercher, remplir un formulaire sans blocage, accomplir une tâche métier en trois clics plutôt que dix. L’UI (User Interface) concerne la qualité visuelle, la lisibilité typographique, les couleurs, les contrastes et la cohérence des composants.'],
  ['Pourquoi payer une phase de maquettage plutôt que de coder directement ?', 'Modifier un écran ou déplacer une étape sur une maquette cliquable prend quelques heures ; réécrire une fonctionnalité déjà développée en base de données et en front-end coûte beaucoup plus cher. Le maquettage sécurise le périmètre et accélère ensuite le développement.'],
  ['Puis-je faire réaliser uniquement l’audit UX ou les maquettes sans vous confier le code ?', 'Tout à fait. Chacune de nos trois formules (Audit dès 690 € HT, Maquettes dès 1 900 € HT, Design system dès 3 900 € HT) peut être commandée indépendamment. Les fichiers sources organisés vous appartiennent et sont directement exploitables par votre équipe interne ou un autre prestataire.'],
  ['Combien d’allers-retours de modifications sont prévus sur les maquettes ?', 'Chaque étape (structure filaire puis maquettes graphiques) inclut des cycles de révision structurés avec vous afin d’affiner la hiérarchie, le vocabulaire et le rendu visuel jusqu’à validation sereine du prototype.'],
  ['Un audit UX à 690 € HT suffit-il à améliorer un site existant sans tout refaire ?', 'Très souvent, oui. Lorsque le socle technique est sain mais que les visiteurs quittent la page sans demander de devis, corriger l’accroche au-dessus de la ligne de flottaison, la navigation mobile et la clarté du formulaire produit un effet rapide sans refonte complète.'],
  ['Prenez-vous en compte l’accessibilité numérique dans vos maquettes ?', 'Oui. Nous contrôlons systématiquement la lisibilité des polices, les contrastes couleurs selon le niveau WCAG AA, la taille des cibles tactiles sur mobile et la clarté des messages d’erreur pour garantir des interfaces confortables au quotidien.'],
 ],
 'rel' => ['web', 'app', 'shop'],
],

'maint' => [
 'title'  => 'Maintenance de site internet et sécurité | Prime Vision',
 'desc'   => 'Maintenance de site internet sans engagement dès {prix} HT/mois : mises à jour de sécurité, sauvegardes et surveillance 24/7. Audit gratuit en ligne.',
 'h1'     => 'Maintenance de site internet, sécurité applicative et supervision DevOps',
 'h2'     => 'Pourquoi un contrat de maintenance de site internet protège votre activité',
 'imgAlt' => 'Supervision technique, sauvegardes externalisées et maintenance du site internet d’une PME',
 'intro'  => [
  'Un site vitrine, une boutique en ligne ou un outil métier laissé sans entretien finit presque toujours par rencontrer un incident au pire moment : certificat SSL expiré, formulaire de contact qui n’envoie plus les messages, ralentissement serveur, extension vulnérable ou sauvegarde introuvable. Mettre en place une maintenance site internet régulière protège votre image et vos demandes entrantes.',
  'Chez Prime Vision Solutions, la maintenance ne se limite pas à cliquer sur un bouton de mise à jour automatique : nous vérifions la compatibilité des correctifs en amont, externalisons vos sauvegardes avec tests de restauration, surveillons la disponibilité de vos pages en continu et maintenons vos en-têtes de sécurité (HTTPS, HSTS, CSP).',
  'Proposés sans durée minimale d’engagement, nos forfaits mensuels s’adaptent aussi bien aux sites développés par notre équipe qu’à la reprise d’un site ou d’une application existante après un premier état des lieux technique.',
 ],
 'who' => [
  'Dirigeants de TPE et PME sans service informatique interne souhaitant déléguer la sécurité, les sauvegardes et la disponibilité de leur site',
  'Entreprises dont le précédent prestataire web ne répond plus et qui cherchent un interlocuteur fiable pour reprendre et stabiliser l’existant',
  'Boutiques e-commerce et applications métiers où la moindre coupure de paiement ou de formulaire représente un manque à gagner immédiat',
  'Structures souhaitant faire évoluer chaque mois leurs textes, pages ou fonctionnalités à budget fixe prévisible plutôt que par devis ponctuels',
 ],
 'inc' => [
  ['Mises à jour de sécurité applicatives et serveur', 'Application contrôlée des correctifs PHP, frameworks, dépendances ou CMS afin de combler les vulnérabilités connues sans casser l’affichage.'],
  ['Sauvegardes automatisées externalisées', 'Copies planifiées de vos fichiers et bases de données hors du serveur principal pour garantir un rétablissement rapide en cas de sinistre.'],
  ['Surveillance 24/7 de disponibilité et certificats', 'Contrôle permanent de la réponse HTTP, de la validité HTTPS/TLS et du bon acheminement des formulaires de contact.'],
  ['Chaîne de déploiement propre (DevOps)', 'Gestion de versions Git, préproduction et mises en ligne sans interruption de service lors de chaque évolution.'],
  ['Heures d’évolutions mensuelles incluses', '2 h/mois dans la formule Équilibre et 5 h/mois dans la formule Premium pour modifier vos pages, visuels, offres ou petites fonctionnalités.'],
  ['Compte-rendu clair et absence d’engagement long', 'Visibilité sur les actions préventives réalisées, rapport mensuel dès la formule Équilibre et liberté d’ajuster votre forfait à tout moment.'],
 ],
 'how' => [
  ['Audit technique d’entrée avant prise en charge', 'Inspection du code source, de l’hébergement, des versions logicielles, des performances, de la sécurité HTTPS et de l’état des sauvegardes actuelles.'],
  ['Remise à niveau initiale et sécurisation', 'Correction éventuelle des vulnérabilités critiques détectées, branchement des sauvegardes externalisées et mise sous contrôle Git.'],
  ['Supervision continue et maintenance préventive', 'Veille de disponibilité 24/7, mises à jour planifiées, vérification des temps de réponse et maintien des bonnes pratiques SEO techniques.'],
  ['Traitement de vos demandes d’évolution et bilan', 'Prise en charge de vos ajustements mensuels (prioritaire en offre Premium) et envoi du suivi régulier. Forfaits mensuels sans durée minimale imposée.'],
 ],
 'tech_section' => [
  'h2'   => 'Environnements techniques pris en charge et pratiques DevOps',
  'lead' => 'Une maintenance sérieuse repose sur la traçabilité des changements, l’isolation des sauvegardes et le durcissement serveur.',
  'items' => [
   ['PHP 8 / Symfony, sites sur mesure & WordPress maîtrisés', 'Nous intervenons sur les architectures PHP/Symfony, Java/Spring Boot, Angular ainsi que sur les sites WordPress/WooCommerce sains nécessitant un encadrement rigoureux.'],
   ['Durcissement HTTP & protection applicative', 'Configuration des en-têtes Content-Security-Policy (CSP), HSTS, X-Frame-Options, protection anti-brute-force et filtrage des requêtes malveillantes.'],
   ['Déploiements versionnés Git & CI/CD', 'Chaque modification est tracée dans un dépôt de code afin de pouvoir revenir instantanément à la version stable précédente au moindre imprévu.'],
   ['Optimisation continue des performances', 'Suivi du TTFB, du cache HTTP, du poids des nouvelles images publiées et de la propreté de l’indexation dans la durée.'],
  ],
 ],
 'proto_section' => [
  'h2'         => 'Trois forfaits mensuels clairs sans engagement et diagnostic immédiat',
  'paragraphs' => [
   'Nos trois formules de maintenance figurent sans frais cachés sur <a href="/tarifs#maint">la page Tarifs</a> : <strong>49 € HT/mois</strong> pour la formule Essentiel (mises à jour de sécurité, sauvegardes et surveillance de disponibilité), <strong>99 € HT/mois</strong> pour la formule Équilibre (tout Essentiel + 2 h de modifications par mois + rapport mensuel) et <strong>199 € HT/mois</strong> pour la formule Premium (tout Équilibre + 5 h de modifications par mois + intervention prioritaire).',
   'Vous souhaitez connaître dès aujourd’hui l’état technique de votre site actuel ? Lancez en dix secondes un <a href="/audit-gratuit">audit gratuit en ligne</a> (vitesse, HTTPS, en-têtes de sécurité, SEO) ou contactez-nous sur la page <a href="/contact?service=maint">demande de reprise en maintenance</a>.',
  ],
  'prototypes' => [
   [
    'url'   => '/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture',
    'title' => 'Architecture web optimisée : cache HTTP, CSP stricte et médias WebP',
    'desc'  => 'Démonstrateur illustrant nos standards techniques de mise en production : rapidité de réponse, absence de scripts tiers superflus et stabilité d’affichage.',
   ],
  ],
 ],
 'faq' => [
  ['Pouvez-vous reprendre la maintenance d’un site que vous n’avez pas créé ?', 'Oui, dans la grande majorité des cas. Nous réalisons d’abord un audit technique rapide du code et de l’hébergement : si la base est saine ou sécurisable simplement, nous la prenons en charge ; si une dette technique trop lourde rend l’entretien plus coûteux qu’une refonte, nous vous le disons franchement.'],
  ['Y a-t-il un engagement de 12 ou 24 mois sur vos forfaits de maintenance ?', 'Non. Nos trois forfaits (49 €, 99 € et 199 € HT/mois) sont proposés sans durée minimale imposée. Vous pouvez passer d’une formule à l’autre selon votre charge d’évolutions ou arrêter sur simple préavis.'],
  ['Que couvrent les 2 h ou 5 h de modifications mensuelles incluses ?', 'Elles couvrent toutes vos évolutions courantes : mise à jour de textes ou de tarifs, ajout d’une nouvelle page ou réalisation, création d’un bandeau saisonnier, ajustement d’un formulaire, optimisation SEO d’une page ou petite évolution fonctionnelle.'],
  ['L’hébergement et le nom de domaine sont-ils remplacés lors de la reprise ?', 'Vous gardez toujours la propriété de votre domaine et le choix de votre hébergeur. Nous pouvons intervenir directement sur votre hébergement actuel (OVHcloud, IONOS, Scaleway, Infomaniak, serveur dédié) ou vous conseiller une migration si vos performances en souffrent.'],
  ['En combien de temps intervenez-vous si notre site rencontre une anomalie ?', 'Notre supervision automatisée alerte immédiatement l’équipe en cas d’indisponibilité. Les clients sous forfait bénéficient d’une prise en charge rapide aux heures ouvrées, avec traitement prioritaire en tête de file pour la formule Premium.'],
  ['Les sauvegardes sont-elles vraiment testées ou simplement programmées ?', 'Programmer une copie ne suffit pas si l’archive est incomplète : lors de la mise en place puis périodiquement, nous vérifions l’intégrité réelle des fichiers et de la base SQL afin de garantir une restauration opérationnelle en cas de besoin.'],
 ],
 'rel' => ['web', 'mobile', 'app'],
],

];
