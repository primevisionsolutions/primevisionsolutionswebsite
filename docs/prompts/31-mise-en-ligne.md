# Prompt 31. Reprise des données et mise en ligne

Mis à jour le 2027-01-02, après les prompts 33 à 38.

**Bloquants :** B5 (PHP 8.5 chez IONOS), B7 (SMTP, Turnstile, clés de production), et tous les points « À confirmer » de `QUESTIONS.md`. Ils bloquent la mise en ligne, pas l'écriture de la commande ni du déploiement.

L’agent prépare. **Le client lance** : l’agent n’accède pas à la production et ne pousse rien.

Branche `feature/31-mise-en-ligne` depuis `develop`. Aucun push, aucune fusion. Tests autorisés, sur des données inventées seulement.

## Base de production : copie de la base locale

Choix de l'utilisateur (2027-01-02). La production reçoit le contenu de la base locale, avec les textes et les ajouts faits dans le dashboard.

- `src/Shared/Command/ExportProductionCommand.php`, `app:export:production` : écrit un export SQL dans un dossier hors du dépôt, passé en option. La base locale est seulement lue, jamais modifiée.
- Structure de toutes les tables, table des migrations comprise. Données : contenus, réglages, médias, langues, catalogue, redirections, clés d'idempotence des imports.
- Sans données : comptes et tout ce qui s'y rattache, demandes, candidatures, abonnés, conversations du chatbot, journaux, sessions, limites d'envoi, statistiques. Liste table par table dans le rapport, avec ce qui est gardé ou vidé. Une table inconnue arrête l'export.
- Les références vers un compte supprimé (auteur d'un article, par exemple) ne doivent pas casser l'import.
- Les secrets chiffrés avec les clés locales (fournisseurs d'IA) ne sont pas exportés : le client les ressaisit en production.
- La commande ne supprime rien d'elle-même. Elle liste les contenus qui ressemblent à des essais (brouillons, titres de test, adresses `localhost` ou `.test` enregistrées, coordonnées provisoires) pour que le client les corrige dans le dashboard avant l'export.
- En production : importer l'export dans une base vide, puis `migrate`, créer les comptes, `app:chatbot:index`. **N'exécuter aucun `app:seed:*` ni `app:import:articles`, `app:import:job-offers`, `app:import:english-data`** : ils recréeraient du contenu supprimé.
- Vérifie en local en important l'export dans la base de test : le site répond sur toutes les adresses du plan du site.

## Déjà fait

`docs/MISE-EN-LIGNE.md` existe. Complète-le, ne le réécris pas. Sa section 4 suppose une base neuve : remplace cette procédure par celle de la copie locale.

## A. Reprise des données

- Le client fournit, hors du dépôt : un **export SQL récent** de la base actuelle et le **dossier des CV**. Ce sont des données personnelles : jamais dans Git, jamais copiées dans le dépôt, supprimées après usage avec l’accord du client.
- Les CV ne sont pas dans la base : l'ancien site les garde en fichiers, dans `data/careers/cv/` de son dossier de stockage (voir `careers_storage_dir()` dans `reference/site-actuel/src/Cms/careers.php`).
- `src/Shared/Command/ImportLegacyCommand.php`, `app:import:legacy` : lit l'ancienne base par une seconde connexion en lecture seule. Mode à blanc par défaut, `--execute` pour écrire. Le dossier des CV est passé en option. Peut être relancée sans doublon.
- Repris : demandes (contact, devis, audit, simulateurs, chatbot), candidatures avec leurs CV copiés dans `var/storage/cv/`, abonnés avec date de consentement. Les jetons sont transformés en empreintes : les anciens liens de désinscription continuent de marcher.
- Non repris : anciens textes, anciens designs, logos fictifs, comptes et mots de passe.
- Les articles et les offres sont déjà repris par `app:import:articles` et `app:import:job-offers` : ne les reprends pas une seconde fois.
- Rapport : lignes lues, écrites, ignorées et pourquoi ; CV attendus, copiés, introuvables. Aucune donnée personnelle dans le rapport ni dans les journaux.

## B. Images envoyées depuis le dashboard

`public/media/` n'est ni dans Git ni dans le déploiement, et la base y renvoie.

- Le guide décrit un envoi **unique**, à la main, avant la bascule, des seuls fichiers de `public/media/` que la base de production référence, avec leurs variantes.
- Ajoute à `app:export:production` la liste de ces fichiers à envoyer.
- Les déploiements suivants ne touchent jamais à `public/media/` ni à `var/`.
- Ne supprime aucun fichier de `public/media/` en local.

## C. Déploiement

Modèle : `reference/site-actuel/.github/workflows/deploy.yml`. Fichier `.github/workflows/deploy.yml`, déclenché **à la main** : tests, `composer install --no-dev --optimize-autoloader`, `APP_RELEASE` égal à l’identifiant du commit, envoi SFTP.

- Envoyés : entre autres `data/`, `config/`, `migrations/`, `templates/`, `translations/`.
- Exclus : `.env`, `.env.local`, `var/`, `public/media/`, `docs/`, `reference/`, `design-elements/`, `tests/`.
- Le nouveau site va dans un **dossier séparé** de l'ancien, jamais par-dessus. La bascule consiste à pointer le domaine sur le nouveau `public/`, le retour arrière à le repointer.
- Les secrets viennent des secrets du dépôt, jamais du fichier.

## D. Guide de mise en ligne

Vérifie que `docs/MISE-EN-LIGNE.md` couvre tout ceci et ajoute ce qui manque :

0. version de la base relevée avec `SELECT VERSION();` ;
1. positions Google Search Console relevées **avant** la bascule ;
2. sauvegarde de l’ancien site, de sa base et de ses CV, avec essai de restauration ;
3. variables d’environnement, noms seulement, dont `APP_URL` et `APP_RELEASE` ;
4. nouveau dossier, PHP 8.5, droits d’écriture sur `var/` et `public/media/` ;
5. export de la base locale, import, migrations, comptes, `app:import:legacy` à blanc puis avec `--execute`, envoi des images, double authentification ;
6. essai sur une adresse de préparation, protégée et en `noindex`, dont le chatbot dans les deux langues avec le vrai fournisseur ;
7. bascule, puis contrôle : adresses principales, formulaire, e-mail, redirections, plan du site ;
8. retour arrière, étape par étape, sans perdre les demandes reçues entre-temps ;
9. sauvegarde quotidienne de la base et des fichiers, mises à jour de sécurité.

## Commits

`feat(export): ajoute l'export de la base pour la production`, `feat(import): ajoute la reprise des données`, `ci: ajoute le déploiement manuel`, `docs: complète la mise en ligne`.

## Rapport final

Ce qui est fait, les commandes que le client doit lancer dans l'ordre, ce qu'il doit fournir, ce qui n'a pas pu être vérifié. Mets à jour `docs/SUIVI.md`.
