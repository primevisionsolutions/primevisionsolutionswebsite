<?php
// Catalogue par défaut (services, URL, tarifs, réalisations, FAQ). Si MySQL est actif,
// le catalogue édité dans /admin/catalog.php (clé CMS catalog) le remplace.
return [

'services' => [
 'web'   => ['Sites web', 'Un site qui présente votre activité et déclenche des demandes de contact.', ['Design sur mesure, pensé pour le mobile', 'Textes rédigés avec vous', 'Référencement de base (SEO)', 'Formulaire de contact et statistiques']],
 'app'   => ['Applications sur mesure', 'Un outil à votre image pour remplacer tableurs et tâches manuelles.', ['Applications métiers et espaces clients', 'Tableaux de bord', 'Comptes et droits d’accès', 'Connexion à vos outils existants']],
 'shop'  => ['Boutiques en ligne', 'Un parcours d’achat simple, du catalogue au paiement.', ['Catalogue et fiches produits', 'Paiement en ligne sécurisé', 'Livraisons et codes promo', 'Gestion des commandes']],
 'ai'    => ['Assistants IA et automatisation', 'Des assistants qui répondent à vos clients et des tâches qui se font toutes seules.', ['Chatbot pour votre site', 'Assistant connecté à vos documents', 'Automatisation de tâches répétitives', 'Transmission à un humain si besoin']],
 'ux'    => ['Design d’interface', 'Des écrans clairs, validés sur maquette avant d’écrire une ligne de code.', ['Audit de votre existant', 'Maquettes et prototypes cliquables', 'Charte graphique digitale', 'Bibliothèque de composants']],
 'maint' => ['Maintenance et évolution', 'Un suivi régulier pour garder vos outils rapides, sûrs et à jour.', ['Mises à jour et sécurité', 'Sauvegardes', 'Surveillance de disponibilité', 'Modifications et évolutions']],
],

// URL des pages de service (routées par src/Core/Router.php)
'slugs' => ['web'=>'creation-site-web','shop'=>'creation-boutique-en-ligne','app'=>'application-sur-mesure','ai'=>'chatbot-ia-et-automatisation','ux'=>'design-ui-ux','maint'=>'maintenance-site-web'],

// TARIFS INDICATIFS EN € HT : [nom, prix de départ, délai indicatif, [points], mise en avant (1)]
'tarifs' => [
 'web'   => ['', [['Essentiel', 790, '1 à 2 semaines', ['Site d’une page, adapté au mobile', 'Formulaire de contact', 'Mise en ligne et nom de domaine']],
                  ['Professionnel', 1490, '3 à 4 semaines', ['Jusqu’à 6 pages sur mesure', 'Rédaction accompagnée et SEO de base', 'Statistiques de visites'], 1],
                  ['Sur mesure', 2900, '5 à 8 semaines', ['Fonctionnalités spécifiques', 'Blog ou espace client', 'Optimisation avancée des performances']]]],
 'app'   => ['', [['Prototype', 2900, '3 à 5 semaines', ['Cadrage et maquettes cliquables', 'Premier module fonctionnel', 'Code source livré']],
                  ['Application', 7900, '2 à 4 mois', ['Application complète', 'Comptes et droits utilisateurs', 'Tableau de bord'], 1],
                  ['Plateforme', 14900, '4 à 6 mois', ['Architecture évolutive', 'Intégrations avec vos outils', 'Formation de vos équipes']]]],
 'shop'  => ['', [['Démarrage', 1900, '3 à 4 semaines', ['Jusqu’à 50 produits', 'Paiement en ligne sécurisé', 'Gestion des commandes']],
                  ['Complète', 3900, '5 à 7 semaines', ['Catalogue illimité', 'Livraisons et codes promo', 'E-mails de commande'], 1],
                  ['Avancée', 6900, '8 à 12 semaines', ['Connexion à votre logiciel de gestion', 'Parcours de commande sur mesure', 'Suivi des performances']]]],
 'ai'    => ['', [['Chatbot', 990, '1 à 2 semaines', ['Réponses à vos questions fréquentes', 'Intégré à votre site', 'Historique des conversations']],
                  ['Assistant connecté', 2490, '3 à 5 semaines', ['Connecté à vos documents et outils', 'Prise de rendez-vous et demandes de devis', 'Passage de relais à un humain'], 1],
                  ['Automatisation', 1500, '2 à 6 semaines', ['Tâches répétitives automatisées', 'Connexion entre vos logiciels', 'Suivi et alertes']]]],
 'ux'    => ['', [['Audit', 690, '1 semaine', ['Analyse de votre site ou application', 'Liste d’améliorations classées', 'Restitution commentée']],
                  ['Maquettes', 1900, '2 à 4 semaines', ['Parcours et maquettes mobile et ordinateur', 'Prototype cliquable', 'Charte graphique de base'], 1],
                  ['Design system', 3900, '4 à 6 semaines', ['Bibliothèque de composants', 'Documentation pour les développeurs', 'Accompagnement à l’intégration']]]],
 'maint' => ['/mois', [['Essentiel', 49, '', ['Mises à jour de sécurité', 'Sauvegardes', 'Surveillance de disponibilité']],
                  ['Équilibre', 99, '', ['Tout l’offre Essentiel', '2 h de modifications par mois', 'Rapport mensuel'], 1],
                  ['Premium', 199, '', ['Tout l’offre Équilibre', '5 h de modifications par mois', 'Intervention prioritaire']]]],
],

// Réalisations : ['titre'=>'Site de X', 'secteur'=>'Restauration', 'resultat'=>'Résultat concret…']
'projects' => [],

'faq' => [
 ['Les tarifs affichés sont-ils définitifs ?', 'Ce sont des prix de départ, hors taxes. Après un premier échange, vous recevez un devis écrit au prix exact, sans engagement.'],
 ['Combien de temps prend un projet ?', 'Chaque offre indique un délai indicatif. Le planning précis est confirmé dans le devis.'],
 ['Qui est propriétaire du site et du code ?', 'Vous. Le code, les contenus et les accès vous sont remis à la livraison.'],
 ['Que se passe-t-il après la mise en ligne ?', 'Vous pouvez gérer vous-même, ou nous confier la maintenance avec un forfait mensuel.'],
 ['Pouvez-vous reprendre un site existant ?', 'Oui. Nous commençons par un audit pour décider s’il vaut mieux l’améliorer ou le refaire.'],
],

];
