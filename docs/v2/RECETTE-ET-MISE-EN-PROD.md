# Version 2 — Recette, mise en production et retour arrière

## Ce qui est garanti automatiquement (CI, à chaque push)

| Vérification | Portée |
|---|---|
| Parité v1 / v2 **sur MySQL 8** | 232 cas publics (pages FR/EN/IT, redirections, erreurs, aperçus, filtres des offres, formulaires dont envois aboutis enregistrés en base) + administration connectée (16 écrans, édition d'article et de page, export CSV, écriture puis relecture) + pages publiques après initialisation des textes en base |
| Parité sans base et avec SQLite | les mêmes 232 cas |
| Tests unitaires, PHPStan niveau 8, style, syntaxe PHP 8.1 et 8.3 | code de la version 2 |

Non couvert par la CI (à vérifier à la main) : envoi réel des e-mails, Turnstile, analyse d'audit d'un vrai
site, contenu des PDF, téléversement d'images, double authentification (code à 6 chiffres), aperçu d'un brouillon.

## Différences volontaires avec la version 1

- **Cache public et administrateur connecté** : en v1, une page publique vue par un administrateur connecté
  pouvait être mise en cache public 5 minutes avec sa barre d'outils (nom, e-mail, jeton). En v2, la présence
  du cookie d'administration désactive toujours le cache public.
- **Audit gratuit dans une autre langue que celle de la page** : le catalogue utilisé pour le rapport est celui
  de la langue du rapport (appel inversé corrigé, ainsi qu'un second appel inversé dans le moteur d'audit).

## Points à tester en priorité dans l'administration

La CI couvre l'affichage des 16 écrans, une écriture (logos clients), l'édition d'un article et d'une page et
l'export CSV. Le traitement de chaque écran ayant été déplacé dans un contrôleur, tester à la main au moins un
enregistrement par écran : article (création, traduction, publication), page, réalisation (avec image), membre
de l'équipe, offre d'emploi et statut d'une candidature, catalogue, textes, langues, maillage, demande de devis
(statut), newsletter (export), réglages, comptes (création, désactivation), double authentification, déconnexion.

## Recette manuelle (30 à 45 minutes)

1. Parcourir : accueil, une page service, tarifs, un article, une réalisation, la liste des offres (filtres
   pôle, compétence, recherche), une offre, contact. Vérifier qu'une adresse inexistante affiche la page 404.
2. Formulaires — vérifier la réception de l'e-mail **et** la ligne dans /admin « Demandes de devis » :
   /contact (devis), chatbot (demande de rendez-vous), simulateur (devis + PDF), configurateur de style,
   démo IA, simulateur mobile, audit gratuit (lancer un audit, télécharger le PDF, demander l'analyse), newsletter
   (e-mail de confirmation, lien de confirmation, lien de désinscription).
3. Carrières : déposer une candidature avec un CV PDF, la retrouver dans /admin, télécharger le CV.
4. Administration : connexion (avec code 2FA si activé), déconnexion, modifier un texte puis vérifier la page
   publique, modifier un réglage, aperçu d'un article en brouillon (lien « Aperçu »), téléverser une image,
   « Optimiser les images existantes ». En étant connecté, visiter une page publique : la barre d'outils
   d'administration s'affiche ; dans une fenêtre privée, la même page ne doit pas l'afficher.

## Mise en production

1. Sauvegarder la base (export phpMyAdmin) et noter le commit actuel de `main`.
2. Fusionner `version-2` dans `main` : le déploiement SFTP se lance automatiquement.
   Aucune migration de base, aucun réglage serveur, aucun `vendor/` à installer.
3. Contrôler aussitôt : accueil, /contact, /admin (connexion), un envoi de formulaire, /sitemap.xml.
4. Ménage facultatif (le déploiement ne supprime rien) : les anciens dossiers `pages/` et `templates/` à la
   racine du serveur ne servent plus. Ils sont inaccessibles depuis le web ; on peut les supprimer par SFTP.
   Les fichiers `public/admin/*.php` sont, eux, remplacés automatiquement par les nouveaux points d'entrée.

## Retour arrière (2 minutes)

`git revert -m 1 <commit de fusion>` puis push sur `main` : la version 1 est redéployée (y compris les
scripts de `public/admin/`). La version 2 ne modifie ni le schéma ni les données : le retour arrière est sans perte.
