# Version 2 — Recette, mise en production et retour arrière

## Ce qui est garanti automatiquement (CI, à chaque push)

| Vérification | Portée |
|---|---|
| Parité v1 / v2 **sur MySQL 8** | 185 cas publics (pages FR/EN/IT, redirections, erreurs, formulaires dont envois aboutis enregistrés en base) + administration connectée (16 écrans, édition d'article et de page, export CSV, écriture puis relecture) + pages publiques après initialisation des textes en base |
| Parité sans base et avec SQLite | les mêmes 185 cas |
| Tests unitaires, PHPStan niveau 8, style, syntaxe PHP 8.1 et 8.3 | code de la version 2 |

Non couvert par la CI (à vérifier à la main) : envoi réel des e-mails, Turnstile, dépôt de CV, analyse d'audit
d'un vrai site, génération des PDF, téléversement d'images dans l'administration.

## Recette manuelle (30 minutes)

1. Parcourir : accueil, une page service, tarifs, un article, une réalisation, une offre d'emploi, contact (FR puis EN).
2. Formulaires — vérifier la réception de l'e-mail **et** la ligne dans /admin « Demandes de devis » :
   chatbot (demande de rendez-vous), simulateur (devis), configurateur de style, démo IA, simulateur mobile,
   audit gratuit (lancer un audit, télécharger le PDF, demander l'analyse), formulaire de devis /contact, newsletter.
3. Carrières : déposer une candidature avec un CV PDF, la retrouver dans /admin, télécharger le CV.
4. Administration : connexion, modifier un texte puis vérifier la page publique, modifier un réglage,
   téléverser une image de réalisation, bouton « Optimiser les images existantes ».

## Mise en production

1. Sauvegarder la base (export phpMyAdmin) et noter le commit actuel de `main`.
2. Fusionner `version-2` dans `main` : le déploiement SFTP se lance automatiquement.
   Aucune migration de base, aucun réglage serveur, aucun `vendor/` à installer.
3. Contrôler aussitôt : accueil, /contact, /admin, un envoi de formulaire.

## Retour arrière (2 minutes)

`git revert -m 1 <commit de fusion>` puis push sur `main` : la version 1 est redéployée.
La version 2 ne modifie ni le schéma ni les données : le retour arrière est sans perte.
(Les 4 anciens scripts `pages/*-lead.php` restent d'ailleurs présents sur le serveur, le déploiement ne supprimant rien.)
