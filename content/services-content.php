<?php
// Contenu des pages de service (une page par service, URL propres définies dans config/catalog.php et Router.php).
// Les tarifs et délais ne sont PAS repris ici : ils viennent de $tarifs (config/catalog.php) pour rester cohérents.
// Champs : title (≈60 car. max), desc (≈155 car. max), h1, h2, imgAlt, intro[], who[], inc[[titre,texte]], how[[titre,texte]], faq[[q,r]], rel[clés]
$svc = [

'web' => [
 'title'  => 'Création de site internet professionnel | Prime Vision Solutions',
 'desc'   => 'Agence de création de site internet professionnel pour TPE et PME : site vitrine sur mesure, mobile-first, rédaction et SEO technique. Devis gratuit.',
 'h1'     => 'Création de site internet professionnel pour TPE et PME',
 'h2'     => 'Un site vitrine sur mesure conçu pour générer des demandes de contact',
 'imgAlt' => 'Conception d’un site internet professionnel responsive pour TPE et PME',
 'intro'  => [
  'Votre site internet est souvent le premier contact avec un futur client ou prescripteur. Nous concevons et développons des sites vitrines sur mesure, rapides et lisibles sur mobile, pensés pour présenter clairement vos savoir-faire et déclencher des demandes de devis qualifiées. Un seul interlocuteur vous accompagne, du cadrage à la mise en ligne.',
  'Nous rédigeons les contenus avec vous, structurons l’arborescence pour le référencement naturel (balises SEO, maillage interne, données structurées, plan du site, Core Web Vitals) et configurons le suivi des visites. Que ce soit pour une création ou une refonte de site internet, le code source, les textes et les accès vous appartiennent intégralement à la livraison.',
 ],
 'who' => [
  'TPE, PME, artisans, commerçants et professions libérales souhaitant créer leur premier site vitrine professionnel',
  'Cabinets d’architectes, bureaux d’études, agences de rénovation et entreprises de services voulant valoriser leurs réalisations et capter des prospects qualifiés',
  'Entreprises dont le site internet actuel est lent, daté sur mobile ou mal référencé sur Google et nécessite une refonte propre',
 ],
 'inc' => [
  ['Design sur mesure, pensé pour le mobile', 'Une maquette fidèle à votre identité, validée avant le développement et conçue d’abord pour une lecture fluide sur smartphone.'],
  ['Textes rédigés avec vous', 'Nous recueillons vos arguments métiers et rédigeons des pages claires, orientées vers les besoins concrets de vos clients.'],
  ['Socle SEO technique et éditorial', 'Titres et méta-descriptions uniques, hiérarchie Hn, balisage Schema.org, plan du site XML et performances de chargement optimisées.'],
  ['Formulaire de contact qualifié et statistiques', 'Les demandes arrivent directement dans votre boîte e-mail, avec suivi de fréquentation respectueux du RGPD.'],
 ],
 'how' => [
  ['Cadrage et arborescence', 'Nous définissons vos objectifs commerciaux, vos cibles, les pages stratégiques et les appels à l’action utiles.'],
  ['Maquette et rédaction', 'Vous validez le design graphique et les textes de chaque page avant le démarrage de l’intégration.'],
  ['Mise en ligne et accompagnement', 'Nous publions le site en HTTPS, contrôlons la vitesse et l’indexation, puis restons disponibles pour la suite.'],
 ],
 'faq' => [
  ['Combien de pages faut-il pour un site vitrine d’entreprise ?', 'Tout dépend de votre activité : une page unique suffit pour lancer une présence claire et être contacté rapidement, tandis qu’un site de 5 à 6 pages permet de dédier une page par prestation (idéal pour le référencement naturel) et de présenter vos réalisations.'],
  ['Puis-je modifier les contenus de mon site moi-même ?', 'Oui, nous pouvons prévoir une administration simple pour mettre à jour vos textes, actualités et réalisations en autonomie, ou assurer ces mises à jour via un forfait de maintenance.'],
  ['Mon site sera-t-il bien référencé sur Google ?', 'Nous livrons un socle SEO complet : structure sémantique, balises, maillage interne, temps de chargement rapide et plan du site. La progression dépend ensuite de la concurrence de votre secteur et des contenus publiés dans la durée, sans promesse artificielle.'],
  ['Le nom de domaine et la mise en ligne sont-ils inclus ?', 'L’offre Essentiel inclut la mise en ligne et le nom de domaine. Pour les offres Professionnel et Sur mesure, le devis écrit détaille précisément l’hébergement et le domaine selon votre configuration existante.'],
 ],
 'rel' => ['maint', 'ux', 'shop'],
],

'shop' => [
 'title'  => 'Création de boutique en ligne e-commerce | Prime Vision Solutions',
 'desc'   => 'Création de boutique en ligne sur mesure pour TPE et PME : catalogue produits, paiement sécurisé, livraisons et gestion des commandes. Devis sans engagement.',
 'h1'     => 'Création de boutique en ligne pour TPE et PME',
 'h2'     => 'Un site e-commerce fluide pour vos clients et simple à gérer au quotidien',
 'imgAlt' => 'Création de boutique en ligne avec catalogue produits et paiement sécurisé',
 'intro'  => [
  'Une boutique en ligne rentable repose sur trois fondamentaux : un catalogue rapide à parcourir sur mobile, un tunnel de paiement rassurant sans friction et une gestion des commandes qui ne vous fait pas perdre vos soirées. Nous concevons des sites e-commerce clairs, du référencement des fiches produits jusqu’à l’encaissement.',
  'Nous partons de votre organisation réelle (références, variantes, modes d’expédition, retrait en magasin, facturation) pour dimensionner votre boutique en ligne. Vous démarrez avec un périmètre maîtrisé, évolutif au rythme de vos ventes.',
 ],
 'who' => [
  'Commerçants, artisans et producteurs qui vendent déjà en magasin et souhaitent ouvrir un canal de vente en ligne direct',
  'Marques et créateurs qui veulent s’affranchir des commissions des places de marché avec leur propre boutique e-commerce',
  'PME souhaitant connecter leur catalogue en ligne à leur logiciel de gestion des stocks ou de facturation',
 ],
 'inc' => [
  ['Catalogue structuré et fiches produits SEO', 'Des fiches claires avec visuels optimisés, variantes, tarifs et balises pensées pour la recherche Google.'],
  ['Paiement en ligne sécurisé', 'Encaissement par carte bancaire et portefeuilles numériques via un prestataire reconnu, choisi selon vos volumes et frais.'],
  ['Livraisons, click & collect et promotions', 'Paramétrage des transporteurs, frais de port, retrait sur place et codes promotionnels.'],
  ['Suivi des commandes et notifications', 'Espace d’administration clair pour préparer vos expéditions et e-mails automatiques à chaque étape pour l’acheteur.'],
 ],
 'how' => [
  ['Cadrage e-commerce', 'Nous analysons votre catalogue, vos règles logistiques, votre fiscalité et le parcours d’achat attendu.'],
  ['Maquette et configuration', 'Vous validez l’ergonomie mobile et ordinateur ainsi que les fiches produits avant l’ouverture.'],
  ['Tests de bout en bout et lancement', 'Nous vérifions panier, paiement, e-mails transactionnels et performances avant la mise en production.'],
 ],
 'faq' => [
  ['Combien de produits puis-je vendre sur ma boutique ?', 'L’offre Démarrage accueille jusqu’à 50 produits pour lancer votre activité rapidement. Dès l’offre Complète, le nombre de produits et de catégories est illimité.'],
  ['Quels moyens de paiement sont proposés aux clients ?', 'Nous intégrons une solution de paiement sécurisée conforme aux normes bancaires européennes (3D Secure), choisie avec vous selon votre banque et vos commissions.'],
  ['Puis-je connecter ma boutique à mon outil de gestion ou ERP ?', 'Oui, l’offre Avancée prévoit la synchronisation avec vos outils de gestion commerciale, stocks ou comptabilité après étude technique.'],
  ['Serai-je autonome pour ajouter des produits et suivre les ventes ?', 'Oui. Vous gérez vos produits, prix, stocks et commandes en toute autonomie grâce à une prise en main incluse à la livraison.'],
 ],
 'rel' => ['web', 'maint', 'ai'],
],

'app' => [
 'title'  => 'Développement d’application web sur mesure | Prime Vision',
 'desc'   => 'Développement d’application web sur mesure et logiciel métier pour PME : portail client, suivi de dossiers, tableaux de bord et API. Code source livré.',
 'h1'     => 'Développement d’application web sur mesure pour entreprise',
 'h2'     => 'Un logiciel métier conçu autour de vos processus, pas un outil rigide de plus',
 'imgAlt' => 'Développement d’application web métier sur mesure avec tableau de bord',
 'intro'  => [
  'Lorsque vos devis, dossiers clients, plannings ou suivis de chantiers sont dispersés entre plusieurs tableurs et boîtes e-mail, les doubles saisies et les oublis freinent votre croissance. Le développement d’une application web sur mesure centralise vos opérations dans un outil fluide qui épouse exactement votre méthode de travail.',
  'Pour sécuriser votre investissement, nous pouvons démarrer par un prototype cliquable et un premier module fonctionnel avant de déployer la plateforme complète. Vous restez propriétaire à 100 % du code source et de vos données.',
 ],
 'who' => [
  'PME, bureaux d’études, cabinets d’architectes et entreprises de rénovation qui pilotent projets, chiffrages ou chantiers sur tableur',
  'Entreprises de services souhaitant ouvrir un portail client sécurisé (dépôt de pièces, suivi d’avancement, historique, factures)',
  'Équipes opérationnelles dont les logiciels actuels ne communiquent pas entre eux et imposent des ressaisies quotidiennes',
 ],
 'inc' => [
  ['Outils métiers et portails clients', 'Interfaces web accessibles sur ordinateur, tablette et mobile, conçues pour vos parcours opérationnels réels.'],
  ['Tableaux de bord et indicateurs', 'Visualisation en temps réel de votre activité, de vos dossiers en cours et de vos chiffres clés.'],
  ['Comptes utilisateurs et gestion des rôles', 'Authentification sécurisée et permissions fines : collaborateurs, partenaires et clients n’accèdent qu’à leur périmètre.'],
  ['Intégration API avec vos logiciels', 'Passerelles avec votre CRM, outil de facturation, messagerie ou base documentaire pour supprimer la double saisie.'],
 ],
 'how' => [
  ['Atelier métier et prototypage', 'Nous formalisons vos règles de gestion et validons chaque écran sur maquette interactive avant de coder.'],
  ['Développement itératif', 'Construction module par module avec démonstrations régulières pour tester et ajuster en conditions réelles.'],
  ['Déploiement, documentation et transfert', 'Mise en production sécurisée, remise du code source documenté et formation de vos équipes.'],
 ],
 'faq' => [
  ['Par quelle étape démarrer un projet de logiciel métier ?', 'Nous recommandons de commencer par l’offre Prototype : elle permet de cadrer le périmètre, valider les écrans cliquables et livrer un premier module concret avant d’engager le budget complet.'],
  ['Quel est le délai de création d’une application web sur mesure ?', 'Comptez 3 à 5 semaines pour un prototype fonctionnel, 2 à 4 mois pour une application métier complète et 4 à 6 mois pour une plateforme multi-modules. Le calendrier précis est engagé dans le devis.'],
  ['Sommes-nous propriétaires du code source livré ?', 'Oui, intégralement. Le code source, la base de données et les accès d’hébergement vous sont remis dès l’offre Prototype, sans verrouillage propriétaire.'],
  ['Pouvez-vous connecter l’application à notre CRM ou logiciel comptable ?', 'Oui, dès lors que vos outils disposent d’une API ou d’imports/exports structurés. Nous vérifions cette faisabilité dès la phase de cadrage.'],
 ],
 'rel' => ['ux', 'ai', 'maint'],
],

'ai' => [
 'title'  => 'Chatbot IA pour entreprise & automatisation | Prime Vision',
 'desc'   => 'Création de chatbot IA sur mesure et automatisation des processus métiers pour TPE et PME : qualification de devis, prise de rendez-vous et workflows.',
 'h1'     => 'Chatbot IA pour entreprise et automatisation des processus métiers',
 'h2'     => 'Un assistant virtuel IA qui qualifie vos demandes et automatise les tâches répétitives',
 'imgAlt' => 'Intégration de chatbot IA et automatisation de processus métiers pour PME',
 'intro'  => [
  'Vos équipes répondent chaque jour aux mêmes sollicitations (tarifs indicatifs, délais, zone d’intervention, prise de rendez-vous) ou passent des heures à recopier des informations d’un formulaire vers vos outils internes. L’intégration d’un chatbot IA sur votre site web permet d’orienter vos visiteurs 24h/24 et de qualifier les demandes de devis avant qu’elles n’arrivent chez vous.',
  'En complément, nos solutions d’automatisation pour PME relient vos applications métiers afin d’exécuter automatiquement relances, notifications, création de dossiers et transferts de documents. Chaque assistant est strictement cadré sur vos données vérifiées, avec passage de relais immédiat vers un collaborateur humain dès que nécessaire.',
 ],
 'who' => [
  'Entreprises de services, agences de rénovation, cabinets et commerces recevant des demandes récurrentes par téléphone ou e-mail',
  'Structures fonctionnant sur rendez-vous ou sur devis qui souhaitent pré-qualifier les projets jour et nuit',
  'TPE et PME voulant automatiser leurs tâches administratives et synchroniser formulaires, CRM, agenda et facturation',
 ],
 'inc' => [
  ['Intégration de chatbot sur votre site web', 'Un assistant conversationnel aux couleurs de votre entreprise qui répond aux questions fréquentes à partir de vos contenus validés.'],
  ['Assistant virtuel connecté à vos documents', 'Recherche fiable dans votre base documentaire métier, pré-qualification des demandes de devis et prise de rendez-vous.'],
  ['Automatisation des processus métiers', 'Enchaînements automatisés entre vos logiciels (e-mails, CRM, tableurs, facturation) avec journal de suivi et alertes.'],
  ['Relais humain maîtrisé et conformité RGPD', 'Transmission instantanée de la conversation et de son contexte à votre équipe dès qu’un échange humain s’impose.'],
 ],
 'how' => [
  ['Audit des gains de temps', 'Nous identifions les questions récurrentes et les tâches administratives qui mobilisent inutilement votre équipe.'],
  ['Configuration et garde-fous', 'Nous paramétrons l’assistant sur vos seules sources métiers et testons ses réponses sur des scénarios réels.'],
  ['Déploiement et amélioration continue', 'Mise en ligne progressive avec suivi des échanges pour affiner la pertinence au fil des semaines.'],
 ],
 'faq' => [
  ['Comment éviter qu’un chatbot IA donne une réponse inexacte ?', 'Nous restreignons ses réponses à votre base de connaissances validée, interdisons toute invention hors périmètre (comme un engagement de prix ferme) et prévoyons un transfert direct vers votre équipe.'],
  ['L’intégration respecte-t-elle le RGPD et la confidentialité ?', 'Oui. Les informations collectées sont limitées au strict nécessaire, l’utilisateur est clairement informé et les durées de conservation sont définies avec vous conformément au RGPD.'],
  ['Quelle différence entre l’offre Chatbot et l’offre Assistant connecté ?', 'Le Chatbot répond aux questions fréquentes sur votre site web. L’Assistant connecté interroge vos documents métiers, recueille un besoin qualifié et peut déclencher une prise de rendez-vous dans vos outils.'],
  ['Peut-on automatiser nos processus métiers sans installer de chatbot ?', 'Tout à fait. L’offre Automatisation fonctionne en arrière-plan pour connecter vos logiciels existants, éliminer les ressaisies et fiabiliser vos flux administratifs.'],
 ],
 'rel' => ['web', 'app', 'maint'],
],

'ux' => [
 'title'  => 'Design UX/UI : audit, maquettes et prototype | Prime Vision',
 'desc'   => 'Conception UX/UI pour site web et application métier : audit ergonomique, maquettes mobile/desktop, prototype cliquable et design system. Devis gratuit.',
 'h1'     => 'Design UX/UI : conception de site web et d’application métier',
 'h2'     => 'Des interfaces claires, testées sur maquette cliquable avant de coder',
 'imgAlt' => 'Maquettes UX/UI et prototype interactif pour site web et application',
 'intro'  => [
  'Une interface efficace se comprend immédiatement, sans formation ni hésitation. Grâce au design UX/UI, nous structurons les parcours utilisateurs et dessinons chaque écran avant d’engager le développement : vous visualisez le résultat final et corrigez les frictions au moment où cela coûte le moins cher.',
  'Nous intervenons aussi bien en amont d’une création de site internet ou d’application sur mesure que sur l’audit ergonomique d’un outil existant dont le taux de conversion ou d’adoption stagne.',
 ],
 'who' => [
  'Dirigeants et porteurs de projet souhaitant valider un prototype cliquable auprès de leurs clients ou équipes avant de développer',
  'PME dont le site web ou le logiciel interne souffre de parcours confus sur mobile ou ordinateur',
  'Équipes techniques ayant besoin d’une charte digitale cohérente et d’un design system prêt à intégrer',
 ],
 'inc' => [
  ['Audit UX de l’existant', 'Analyse concrète des points de blocage dans vos parcours actuels et plan d’actions classé par impact.'],
  ['Maquettes haute fidélité & prototype cliquable', 'Écrans mobile et ordinateur interactifs pour tester l’enchaînement réel avant toute ligne de code.'],
  ['Identité digitale et accessibilité', 'Palette, contrastes lisibles, hiérarchie typographique et états d’interaction conformes aux bonnes pratiques d’accessibilité.'],
  ['Design system et composants réutilisables', 'Bibliothèque structurée (boutons, formulaires, cartes, tableaux) documentée pour accélérer le développement.'],
 ],
 'how' => [
  ['Observation et objectifs', 'Nous étudions vos utilisateurs cibles, leurs usages réels et les actions clés à simplifier.'],
  ['Architecture et maquettage', 'Création des parcours (wireframes), déclinaison graphique mobile/desktop et assemblage du prototype interactif.'],
  ['Validation et livrables prêts à coder', 'Ajustements avec vos retours, puis livraison des sources organisées pour nos développeurs ou les vôtres.'],
 ],
 'faq' => [
  ['À quoi sert concrètement un prototype cliquable ?', 'Il permet de naviguer d’écran en écran comme sur le futur site ou logiciel afin de valider l’ergonomie, le vocabulaire et le périmètre fonctionnel avant d’investir dans le code.'],
  ['Que contient la restitution d’un audit UX ?', 'Un diagnostic illustré des freins rencontrés par vos visiteurs (navigation, lisibilité mobile, formulaires, réassurance) accompagné de recommandations priorisées.'],
  ['Pouvons-nous confier l’intégration des maquettes à notre propre équipe ?', 'Oui. Nos livrables UX/UI et notre offre Design system sont structurés et documentés pour être repris directement par n’importe quelle équipe de développement.'],
 ],
 'rel' => ['web', 'app', 'shop'],
],

'maint' => [
 'title'  => 'Maintenance de site web, sécurité & DevOps | Prime Vision',
 'desc'   => 'Maintenance de site web, sécurité et services DevOps pour PME : sauvegardes, surveillance 24/7, déploiement automatisé et évolutions mensuelles sans engagement.',
 'h1'     => 'Maintenance de site web, sécurité et accompagnement DevOps',
 'h2'     => 'Des outils rapides, sauvegardés, surveillés et déployés dans les règles de l’art',
 'imgAlt' => 'Maintenance technique, sécurité, sauvegardes et supervision DevOps de site web',
 'intro'  => [
  'Sans suivi régulier, un site internet ou une application métier s’expose rapidement aux failles de sécurité, aux ralentissements, aux certificats expirés ou aux formulaires silencieux. Notre service de maintenance web et d’accompagnement DevOps assure la continuité, la rapidité et la protection de vos outils en production.',
  'Nous mettons en place des déploiements fiables, des sauvegardes externalisées, une surveillance de disponibilité continue et, selon le forfait choisi, des heures d’évolution mensuelles pour faire grandir votre site sans ouvrir un nouveau chantier à chaque modification.',
 ],
 'who' => [
  'TPE et PME souhaitant déléguer la sécurité, les sauvegardes et la supervision technique de leur site ou application',
  'Entreprises disposant d’un site réalisé par un précédent prestataire et recherchant un partenaire réactif pour le reprendre en main',
  'Structures ayant besoin d’automatiser leurs mises en ligne (DevOps) et de faire évoluer régulièrement leurs pages ou fonctionnalités',
 ],
 'inc' => [
  ['Mises à jour de sécurité et environnement', 'Application régulière des correctifs applicatifs et serveur pour réduire les risques d’intrusion ou d’indisponibilité.'],
  ['Sauvegardes automatisées et restauration', 'Copies planifiées de vos fichiers et bases de données afin de rétablir rapidement votre activité en cas d’incident.'],
  ['Supervision et déploiement maîtrisé (DevOps)', 'Surveillance de disponibilité, contrôle des performances et processus de mise en ligne propre sans coupure.'],
  ['Heures de modifications et d’évolutions', 'Ajout de contenus, ajustements visuels ou petites fonctionnalités inclus chaque mois dans les offres Équilibre et Premium.'],
 ],
 'how' => [
  ['Audit technique initial', 'Vérification du code, de l’hébergement, des performances, du HTTPS et des sauvegardes existantes avant prise en charge.'],
  ['Mise sous supervision et sécurisation', 'Configuration des sauvegardes automatiques, des alertes de disponibilité et de la chaîne de déploiement.'],
  ['Suivi mensuel et évolutions', 'Maintenance préventive continue, interventions sur demande et rapport mensuel selon votre formule.'],
 ],
 'faq' => [
  ['Pouvez-vous assurer la maintenance d’un site créé par une autre agence ?', 'Oui, dans la majorité des cas. Nous réalisons d’abord un état des lieux technique rapide pour vérifier la qualité du code et de l’hébergement avant de mettre le suivi en place.'],
  ['Comment fonctionne la surveillance en cas de panne ?', 'Nos outils contrôlent la disponibilité du site en continu et alertent notre équipe en cas d’anomalie. Le forfait Premium inclut une prise en charge prioritaire.'],
  ['Y a-t-il une durée minimale d’engagement sur les forfaits ?', 'Non. Nos forfaits mensuels sont proposés sans durée minimale imposée : vous restez libre d’ajuster ou d’arrêter votre formule selon vos besoins.'],
 ],
 'rel' => ['web', 'app', 'shop'],
],

];
