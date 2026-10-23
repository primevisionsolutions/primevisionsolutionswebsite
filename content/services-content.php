<?php
// Contenu des pages de service (une page par service, URL propres définies dans config.php et .htaccess).
// Les tarifs et délais ne sont PAS repris ici : ils viennent de $tarifs (config.php) pour rester cohérents.
// Champs : title (≈60 car. max), desc (≈155 car. max), h1, h2, intro[], who[], inc[[titre,texte]], how[[titre,texte]], faq[[q,r]], rel[clés]
$svc = [

'web' => [
 'title' => 'Création de site web pour TPE et PME | Prime Vision Solutions',
 'desc'  => 'Création de site web pour TPE et PME : design sur mesure adapté au mobile, textes rédigés avec vous, bases du SEO, formulaire de contact. Devis sans engagement.',
 'h1'    => 'Création de site web pour TPE et PME',
 'h2'    => 'Un site web qui apporte des demandes de contact',
 'intro' => [
  'Votre site est souvent le premier contact avec un futur client. Nous créons des sites rapides, lisibles sur mobile et pensés pour une seule chose : vous apporter des demandes de contact. Un seul interlocuteur vous répond, du cadrage à la mise en ligne.',
  'Nous rédigeons les textes avec vous, nous structurons les pages pour que les moteurs de recherche comprennent votre activité (titres, balises, plan du site, vitesse) et nous installons des statistiques de visites. Le code, les contenus et les accès vous sont remis à la livraison.',
 ],
 'who' => ['Artisans, commerçants, professions libérales et PME qui n’ont pas encore de site', 'Entreprises dont le site est ancien, lent ou difficile à lire sur téléphone', 'Structures qui veulent un site qu’elles peuvent faire évoluer sans repartir de zéro'],
 'inc' => [
  ['Design sur mesure, pensé pour le mobile', 'Une maquette à votre image, validée avant le développement et conçue d’abord pour l’écran du téléphone.'],
  ['Textes rédigés avec vous', 'Nous recueillons vos informations et rédigeons des pages claires, qui parlent de vos clients avant de parler de vous.'],
  ['Référencement de base (SEO)', 'Titres et descriptions uniques, structure des pages, balises, plan du site et vitesse de chargement soignés.'],
  ['Formulaire de contact et statistiques', 'Les demandes arrivent directement par e-mail, et vous suivez les visites pour savoir ce qui fonctionne.'],
 ],
 'how' => [
  ['Cadrage', 'Nous définissons vos objectifs, vos clients, les pages utiles et le message à faire passer.'],
  ['Maquette et textes', 'Vous validez le design et les textes avant le développement.'],
  ['Mise en ligne et suivi', 'Nous publions, vérifions les performances et les statistiques, puis nous restons disponibles.'],
 ],
 'faq' => [
  ['Combien de pages faut-il pour un site d’entreprise ?', 'Cela dépend de votre activité. Une seule page suffit pour vous présenter et être contacté. Plusieurs pages permettent de détailler chaque service et de rassurer. Nous le décidons ensemble lors du cadrage.'],
  ['Puis-je modifier mon site moi-même ?', 'Oui, nous pouvons prévoir des contenus que vous modifiez vous-même. Vous pouvez aussi nous confier les modifications avec un forfait de maintenance.'],
  ['Mon site sera-t-il visible sur Google ?', 'Nous soignons les bases du référencement : structure, balises, vitesse et plan du site. Le positionnement dépend ensuite de votre concurrence et des contenus publiés dans la durée, et personne ne peut le garantir.'],
  ['Le nom de domaine est-il compris ?', 'L’offre Essentiel comprend la mise en ligne et le nom de domaine. Pour les autres offres, le devis précise ce qui est inclus.'],
 ],
 'rel' => ['maint', 'ux', 'shop'],
],

'shop' => [
 'title' => 'Création de boutique en ligne | Prime Vision Solutions',
 'desc'  => 'Création de boutique en ligne pour TPE et PME : catalogue, paiement sécurisé, livraisons, codes promo et suivi des commandes. Devis sans engagement.',
 'h1'    => 'Création de boutique en ligne pour TPE et PME',
 'h2'    => 'Une boutique en ligne simple à gérer',
 'intro' => [
  'Une boutique en ligne efficace repose sur trois choses : un catalogue facile à parcourir, un paiement sans friction et une gestion des commandes qui ne vous prend pas vos soirées. Nous construisons des parcours d’achat simples, du catalogue au paiement.',
  'Nous partons de votre façon de vendre (produits, livraison, volumes) pour dimensionner la boutique. Vous démarrez avec l’essentiel, puis vous ajoutez des fonctions quand le besoin se confirme.',
 ],
 'who' => ['Commerçants et créateurs qui vendent déjà en boutique ou sur les marchés', 'Marques qui dépendent d’une place de marché et veulent leur propre vitrine', 'Entreprises qui souhaitent relier la boutique à leur logiciel de gestion'],
 'inc' => [
  ['Catalogue et fiches produits', 'Des fiches claires, avec photos, descriptions et variantes, faciles à mettre à jour.'],
  ['Paiement en ligne sécurisé', 'Un paiement fiable pour vos clients, avec une solution choisie avec vous selon votre activité.'],
  ['Livraisons et codes promo', 'Vos modes de livraison, vos tarifs d’expédition et vos opérations commerciales.'],
  ['Gestion des commandes', 'Vous suivez les commandes depuis un espace d’administration, et vos clients sont informés par e-mail.'],
 ],
 'how' => [
  ['Cadrage', 'Nous recensons vos produits, vos modes de livraison et votre manière de vendre.'],
  ['Maquette et paramétrage', 'Vous validez le parcours d’achat et la présentation du catalogue avant la mise en place.'],
  ['Tests et lancement', 'Nous testons une commande complète, du panier au paiement, avant d’ouvrir la boutique.'],
 ],
 'faq' => [
  ['Combien de produits puis-je vendre ?', 'L’offre Démarrage couvre jusqu’à 50 produits. À partir de l’offre Complète, le catalogue est illimité.'],
  ['Comment mes clients paient-ils ?', 'Par un service de paiement en ligne sécurisé. Nous choisissons avec vous la solution la plus adaptée à votre activité et à ses frais.'],
  ['Puis-je relier la boutique à mon logiciel de gestion ?', 'Oui, c’est prévu dans l’offre Avancée. Le devis précise les outils concernés.'],
  ['Puis-je ajouter des produits moi-même ?', 'Oui. Vous gérez votre catalogue et vos commandes, et nous vous montrons comment faire à la livraison.'],
 ],
 'rel' => ['web', 'maint', 'ai'],
],

'app' => [
 'title' => 'Application sur mesure pour entreprise | Prime Vision Solutions',
 'desc'  => 'Application sur mesure pour entreprise : outil métier, espace client, tableau de bord. Prototype cliquable d’abord, code source livré. Devis sans engagement.',
 'h1'    => 'Développement d’application sur mesure pour entreprise',
 'h2'    => 'Un outil à votre image, pas un logiciel de plus',
 'intro' => [
  'Quand les tableurs, les e-mails et les appels ne suffisent plus, une application sur mesure remet de l’ordre. Elle suit votre façon de travailler, au lieu de vous obliger à vous adapter à un logiciel standard.',
  'Nous commençons par un prototype cliquable pour valider l’idée avant d’investir dans la version complète. Vous gardez le code source et la maîtrise de votre outil.',
 ],
 'who' => ['Entreprises qui gèrent dossiers, devis ou plannings dans des tableurs', 'Sociétés qui veulent offrir un espace client à leurs clients', 'Équipes dont les outils actuels ne communiquent pas entre eux'],
 'inc' => [
  ['Applications métiers et espaces clients', 'Des écrans et des fonctions qui correspondent à vos tâches réelles.'],
  ['Tableaux de bord', 'Vos chiffres clés au même endroit, sans les recopier à la main.'],
  ['Comptes et droits d’accès', 'Chaque utilisateur voit uniquement ce qui le concerne.'],
  ['Connexion à vos outils existants', 'Nous relions l’application à vos logiciels pour éviter les doubles saisies.'],
 ],
 'how' => [
  ['Cadrage et maquettes', 'Nous définissons le besoin et vous voyez l’application avant qu’elle soit développée.'],
  ['Développement par étapes', 'Vous testez chaque module au fur et à mesure et vous ajustez.'],
  ['Livraison et évolutions', 'Nous remettons le code et la documentation, et nous restons disponibles pour la suite.'],
 ],
 'faq' => [
  ['Par où commencer ?', 'Par un cadrage et un prototype cliquable (offre Prototype). Vous voyez et testez l’outil avant que le développement complet ne commence.'],
  ['Combien de temps faut-il ?', 'Chaque offre indique un délai indicatif, de quelques semaines pour un prototype à plusieurs mois pour une plateforme. Le planning exact figure dans le devis.'],
  ['Le code source m’appartient-il ?', 'Oui. Le code, les contenus et les accès vous sont remis à la livraison. Le code source est livré dès l’offre Prototype.'],
  ['Pouvez-vous relier l’application à nos outils actuels ?', 'Souvent oui, selon les outils concernés. C’est étudié dès le cadrage.'],
 ],
 'rel' => ['ux', 'ai', 'maint'],
],

'ai' => [
 'title' => 'Chatbot IA et automatisation pour PME | Prime Vision Solutions',
 'desc'  => 'Chatbot IA pour votre site et automatisation des tâches répétitives : questions fréquentes, rendez-vous, relais vers un humain. Devis sans engagement.',
 'h1'    => 'Chatbot IA et automatisation pour votre entreprise',
 'h2'    => 'Un assistant qui répond, des tâches qui se font toutes seules',
 'intro' => [
  'Un chatbot répond à vos clients à toute heure aux questions qui reviennent sans cesse (horaires, tarifs, délais, disponibilités), prend des rendez-vous et vous transmet les demandes qui méritent une vraie réponse humaine.',
  'L’automatisation, elle, prend en charge les tâches répétitives entre vos logiciels : saisies, relances, notifications, transferts de données. Un chatbot ne sait pas tout : nous définissons avec vous ce qu’il peut dire, ce qu’il ne doit pas dire et à quel moment il passe la main.',
 ],
 'who' => ['Entreprises qui répondent toujours aux mêmes questions par e-mail ou par téléphone', 'Commerces et services qui fonctionnent sur rendez-vous', 'Équipes qui recopient des données d’un outil à l’autre'],
 'inc' => [
  ['Chatbot pour votre site', 'Un assistant intégré à votre site, qui répond aux questions fréquentes à partir de vos informations.'],
  ['Assistant connecté à vos documents', 'Un assistant qui s’appuie sur vos documents et vos outils, prend des rendez-vous et recueille des demandes de devis.'],
  ['Automatisation de tâches répétitives', 'Vos logiciels reliés entre eux, avec suivi et alertes en cas de problème.'],
  ['Transmission à un humain', 'Quand le sujet sort du cadre, la conversation vous est passée avec son historique.'],
 ],
 'how' => [
  ['Choix des cas d’usage', 'Nous listons les questions et les tâches qui vous font perdre le plus de temps.'],
  ['Paramétrage et tests', 'Nous alimentons l’assistant avec vos contenus et vérifions ses réponses sur vos cas réels.'],
  ['Mise en service et suivi', 'Nous consultons l’historique des conversations avec vous pour améliorer l’assistant.'],
 ],
 'faq' => [
  ['Un chatbot peut-il se tromper ?', 'Comme tout assistant automatique, oui. C’est pourquoi nous le limitons à vos informations et prévoyons un passage de relais vers un humain.'],
  ['Les conversations sont-elles conservées ?', 'L’offre Chatbot comprend un historique des conversations. Les modalités de conservation et d’information des utilisateurs (RGPD) sont définies avec vous.'],
  ['Quelle différence entre un chatbot et un assistant connecté ?', 'Le chatbot répond aux questions fréquentes sur votre site. L’assistant connecté va plus loin : il s’appuie sur vos documents et vos outils, prend des rendez-vous et des demandes de devis.'],
  ['Peut-on automatiser sans chatbot ?', 'Oui. L’offre Automatisation relie vos logiciels et déclenche les tâches répétitives, avec suivi et alertes.'],
 ],
 'rel' => ['web', 'app', 'maint'],
],

'ux' => [
 'title' => 'Design UX/UI de site et d’application | Prime Vision Solutions',
 'desc'  => 'Design UX/UI : audit, maquettes, prototype cliquable et charte graphique pour votre site ou application, validés avant développement. Devis sans engagement.',
 'h1'    => 'Design UX/UI : maquettes de site et d’application',
 'h2'    => 'Des écrans clairs, validés avant le développement',
 'intro' => [
  'Un bon écran se comprend sans mode d’emploi. Nous concevons les parcours et les interfaces, puis nous les faisons valider sur maquette avant d’écrire la moindre ligne de code. Vous évitez ainsi de payer en développement ce qu’un dessin aurait permis de corriger.',
  'Vous pouvez nous confier la conception seule, ou l’ensemble, du design jusqu’au développement.',
 ],
 'who' => ['Porteurs de projet qui veulent visualiser leur site ou application avant de le développer', 'Entreprises dont l’interface est confuse ou vieillissante', 'Équipes qui ont besoin d’un langage graphique cohérent entre leurs outils'],
 'inc' => [
  ['Audit de votre existant', 'Nous repérons ce qui freine vos visiteurs ou utilisateurs et classons les améliorations par priorité.'],
  ['Maquettes et prototypes cliquables', 'Vous testez le parcours comme sur le vrai produit, sans qu’il soit encore développé.'],
  ['Charte graphique digitale', 'Couleurs, typographies et règles d’usage adaptées aux écrans.'],
  ['Bibliothèque de composants', 'Boutons, formulaires, menus : des éléments réutilisables et documentés pour vos développeurs.'],
 ],
 'how' => [
  ['Analyse', 'Nous examinons l’existant, vos utilisateurs et leurs objectifs.'],
  ['Conception', 'Parcours, maquettes mobile et ordinateur, puis prototype cliquable.'],
  ['Validation et remise', 'Nous ajustons avec vous et remettons les fichiers et la documentation.'],
 ],
 'faq' => [
  ['Qu’est-ce qu’un prototype cliquable ?', 'Une maquette interactive : vous cliquez comme sur le vrai site ou la vraie application, qui n’est pas encore développé.'],
  ['À quoi sert l’audit ?', 'À repérer ce qui gêne vos visiteurs ou vos utilisateurs et à classer les améliorations. Il se termine par une restitution commentée.'],
  ['Dois-je aussi commander le développement ?', 'Non. Les maquettes et la documentation peuvent être remises à vos propres développeurs, notamment avec l’offre Design system.'],
 ],
 'rel' => ['web', 'app', 'shop'],
],

'maint' => [
 'title' => 'Maintenance de site web et sécurité | Prime Vision Solutions',
 'desc'  => 'Maintenance de site web : mises à jour de sécurité, sauvegardes, surveillance de disponibilité et modifications. Forfaits mensuels sans durée minimale imposée.',
 'h1'    => 'Maintenance de site web : mises à jour, sauvegardes et sécurité',
 'h2'    => 'Un site à jour, sauvegardé et surveillé',
 'intro' => [
  'Un site qui n’est pas entretenu vieillit vite : failles de sécurité, pages lentes, formulaire en panne sans que personne ne s’en aperçoive. Un forfait mensuel garde vos outils à jour, sauvegardés et surveillés.',
  'Vous choisissez le niveau de suivi, de la simple veille technique à des heures de modification incluses chaque mois pour faire évoluer votre site sans devis à chaque fois.',
 ],
 'who' => ['Entreprises dont le site a été créé par nous ou par un autre prestataire', 'Structures sans compétence technique en interne', 'Professionnels qui veulent des modifications régulières à coût maîtrisé'],
 'inc' => [
  ['Mises à jour et sécurité', 'Votre site reste à jour pour limiter les failles connues.'],
  ['Sauvegardes', 'Des copies de votre site pour pouvoir le restaurer en cas de problème.'],
  ['Surveillance de disponibilité', 'Nous sommes alertés si votre site ne répond plus.'],
  ['Modifications et évolutions', 'Textes, pages, petites fonctions : des heures de modification selon le forfait choisi.'],
 ],
 'how' => [
  ['État des lieux', 'Nous vérifions l’état technique du site, même s’il n’a pas été créé par nous.'],
  ['Mise en place du suivi', 'Sauvegardes, surveillance et mises à jour sont configurées.'],
  ['Suivi régulier', 'Selon le forfait, vous recevez un rapport mensuel et bénéficiez d’interventions rapides.'],
 ],
 'faq' => [
  ['Pouvez-vous maintenir un site que vous n’avez pas créé ?', 'Souvent oui, après un audit rapide pour vérifier son état technique.'],
  ['Que se passe-t-il si mon site tombe en panne ?', 'La surveillance de disponibilité nous alerte. L’offre Premium prévoit une intervention prioritaire.'],
  ['Puis-je arrêter quand je veux ?', 'Les forfaits sont proposés sans durée minimale imposée. Les conditions exactes figurent dans le devis.'],
 ],
 'rel' => ['web', 'app', 'shop'],
],

];
