<?php
// Catalogue par défaut (services, URL, tarifs, réalisations, FAQ). Si MySQL est actif,
// le catalogue édité dans /admin/texts.php ou /admin/catalog.php fusionne par-dessus.
return [

'services' => [
 'web'    => ['Sites web', 'Un site qui présente votre activité et déclenche des demandes de contact.', ['Design sur mesure, pensé pour le mobile', 'Textes rédigés avec vous', 'Référencement de base (SEO)', 'Formulaire de contact et statistiques']],
 'app'    => ['Applications sur mesure', 'Un outil à votre image pour remplacer tableurs et tâches manuelles.', ['Applications métiers et espaces clients', 'Tableaux de bord', 'Comptes et droits d’accès', 'Connexion à vos outils existants']],
 'shop'   => ['Boutiques en ligne', 'Un parcours d’achat simple, du catalogue au paiement.', ['Catalogue et fiches produits', 'Paiement en ligne sécurisé', 'Livraisons et codes promo', 'Gestion des commandes']],
 'mobile' => ['Applications mobiles iOS & Android', 'Des applications mobiles fluides (iOS, Android et cross-plateforme) publiées sur les stores.', ['Développement iOS, Android & cross-plateforme', 'Notifications push et mode hors-ligne', 'API sécurisée et espace d’administration', 'Publication App Store & Google Play accompagnée']],
 'ai'     => ['Assistants IA et automatisation', 'Des assistants qui répondent à vos clients et des tâches qui se font toutes seules.', ['Chatbot pour votre site', 'Assistant connecté à vos documents', 'Automatisation de tâches répétitives', 'Transmission à un humain si besoin']],
 'data'   => ['Data Science & Ingénierie des données', 'Analyse, intégration multi-sources, pipelines de données et modèles prédictifs pour piloter votre activité.', ['Tableaux de bord décisionnels (BI) temps réel', 'Intégration & pipelines de données (ETL / API)', 'Entrepôt de données centralisé et gouvernance', 'Data Science, prévisions et Machine Learning']],
 'ux'     => ['Design d’interface', 'Des écrans clairs, validés sur maquette avant d’écrire une ligne de code.', ['Audit de votre existant', 'Maquettes et prototypes cliquables', 'Charte graphique digitale', 'Bibliothèque de composants']],
 'maint'  => ['Maintenance et évolution', 'Un suivi régulier pour garder vos outils rapides, sûrs et à jour.', ['Mises à jour et sécurité', 'Sauvegardes', 'Surveillance de disponibilité', 'Modifications et évolutions']],
],

// URL des pages de service (routées par src/Core/Router.php)
'slugs' => [
 'web'    => 'creation-site-web',
 'shop'   => 'creation-boutique-en-ligne',
 'app'    => 'application-sur-mesure',
 'mobile' => 'developpement-application-mobile-ios-android',
 'ai'     => 'chatbot-ia-et-automatisation',
 'data'   => 'analyse-ingenierie-donnees-data-science',
 'ux'     => 'design-ui-ux',
 'maint'  => 'maintenance-site-web',
],

// TARIFS INDICATIFS EN € HT : [nom, prix de départ, délai indicatif, [points], mise en avant (1)]
'tarifs' => [
 'web'    => ['', [['Essentiel', 790, '1 à 2 semaines', ['Site d’une page, adapté au mobile', 'Formulaire de contact', 'Mise en ligne et nom de domaine']],
                   ['Professionnel', 1490, '3 à 4 semaines', ['Jusqu’à 6 pages sur mesure', 'Rédaction accompagnée et SEO de base', 'Statistiques de visites'], 1],
                   ['Sur mesure', 2900, '5 à 8 semaines', ['Fonctionnalités spécifiques', 'Blog ou espace client', 'Optimisation avancée des performances']]]],
 'app'    => ['', [['Prototype', 2900, '3 à 5 semaines', ['Cadrage et maquettes cliquables', 'Premier module fonctionnel', 'Code source livré']],
                   ['Application', 7900, '2 à 4 mois', ['Application complète', 'Comptes et droits utilisateurs', 'Tableau de bord'], 1],
                   ['Plateforme', 14900, '4 à 6 mois', ['Architecture évolutive', 'Intégrations avec vos outils', 'Formation de vos équipes']]]],
 'shop'   => ['', [['Démarrage', 1900, '3 à 4 semaines', ['Jusqu’à 50 produits', 'Paiement en ligne sécurisé', 'Gestion des commandes']],
                   ['Complète', 3900, '5 à 7 semaines', ['Catalogue illimité', 'Livraisons et codes promo', 'E-mails de commande'], 1],
                   ['Avancée', 6900, '8 à 12 semaines', ['Connexion à votre logiciel de gestion', 'Parcours de commande sur mesure', 'Suivi des performances']]]],
 'mobile' => ['', [['MVP Cross-plateforme', 3900, '4 à 6 semaines', ['Socle unique iOS & Android (Flutter / React Native)', 'Jusqu’à 8 écrans clés, comptes et authentification', 'Accompagnement publication App Store & Google Play']],
                   ['Application Complète', 7900, '2 à 3 mois', ['Parcours iOS & Android complet, push & mode hors-ligne', 'API métier sécurisée et back-office d’administration', 'Caméra, géolocalisation, QR code ou paiement mobile'], 1],
                   ['Écosystème Natif / Avancé', 14900, '3 à 5 mois', ['Architecture haute performance (Swift/Kotlin ou hybride)', 'Synchronisation temps réel, ERP/CRM, IoT ou IA embarquée', 'Tests automatisés et accompagnement post-lancement']]]],
 'ai'     => ['', [['Chatbot', 990, '1 à 2 semaines', ['Réponses à vos questions fréquentes', 'Intégré à votre site', 'Historique des conversations']],
                   ['Assistant connecté', 2490, '3 à 5 semaines', ['Connecté à vos documents et outils', 'Prise de rendez-vous et demandes de devis', 'Passage de relais à un humain'], 1],
                   ['Automatisation', 1500, '2 à 6 semaines', ['Tâches répétitives automatisées', 'Connexion entre vos logiciels', 'Suivi et alertes']]]],
 'data'   => ['', [['Audit Data & BI', 1900, '2 à 3 semaines', ['Audit, nettoyage et structuration de vos données', 'Connexion de 1 à 3 sources (CRM, ERP, e-commerce)', 'Tableau de bord décisionnel interactif (KPIs temps réel)']],
                   ['Ingénierie & ETL', 4500, '4 à 6 semaines', ['Pipelines ETL automatisés et réconciliation multi-sources', 'Entrepôt de données centralisé (Data Warehouse SQL/Cloud)', 'Contrôle qualité, conformité RGPD et alertes d’anomalies'], 1],
                   ['Data Science & IA', 8900, '6 à 10 semaines', ['Modèles prédictifs sur mesure (ventes, stocks, scoring)', 'Mise en production API connectée à vos outils métiers', 'Documentation complète et transfert de compétences']]]],
 'ux'     => ['', [['Audit', 690, '1 semaine', ['Analyse de votre site ou application', 'Liste d’améliorations classées', 'Restitution commentée']],
                   ['Maquettes', 1900, '2 à 4 semaines', ['Parcours et maquettes mobile et ordinateur', 'Prototype cliquable', 'Charte graphique de base'], 1],
                   ['Design system', 3900, '4 à 6 semaines', ['Bibliothèque de composants', 'Documentation pour les développeurs', 'Accompagnement à l’intégration']]]],
 'maint'  => ['/mois', [['Essentiel', 49, '', ['Mises à jour de sécurité', 'Sauvegardes', 'Surveillance de disponibilité']],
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
