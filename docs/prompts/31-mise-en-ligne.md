# Prompt 31. Reprise des données et mise en ligne

**Bloquants :** B2, B4, B5, B6, B7, et tous les points « À confirmer » de `QUESTIONS.md`.

L’agent prépare. **Le client lance** : l’agent n’accède pas à la production et ne pousse rien.

## A. Reprise des données

- Le client fournit un export SQL de la base actuelle, placé hors du dépôt. Il contient des données personnelles : jamais dans Git, supprimé après usage, avec l’accord du client.
- `src/Shared/Command/ImportLegacyCommand.php`, `app:import:legacy` : importe dans une seconde connexion en lecture seule. Mode à blanc par défaut, `--execute` pour écrire. Peut être relancée sans doublon.
- Repris : demandes, candidatures avec leurs CV, abonnés avec date de consentement. Les jetons sont transformés en empreintes : les anciens liens de désinscription continuent de marcher.
- Non repris : anciens textes, anciens designs, logos fictifs, mots de passe.
- Le contenu nouveau (articles, réalisations, offres) vient des maquettes, par des commandes `app:seed:*`.
- Rapport : lignes lues, écrites, ignorées et pourquoi.

## B. Déploiement

Modèle : `reference/site-actuel/.github/workflows/`. Fichier `.github/workflows/deploy.yml`, déclenché **à la main** : tests, `composer install --no-dev --optimize-autoloader`, `APP_RELEASE` égal à l’identifiant du commit, envoi SFTP. Exclus : `.env.local`, `var/`, `public/media/`, `docs/`, `reference/`, `tests/`.

`docs/MISE-EN-LIGNE.md` décrit :

0. version de la base relevée avec `SELECT VERSION();` ;
1. sauvegarde de l’ancien site et de sa base, avec essai de restauration ;
2. variables d’environnement, noms seulement ;
3. domaine pointé sur `public/`, PHP 8.5, droits d’écriture sur `var/` et `public/media/` ;
4. migrations par SSH (`php bin/console migrate`), import, création du compte ;
5. essai sur une adresse de préparation, protégée et en `noindex` ;
6. bascule, puis contrôle : adresses principales, formulaire, e-mail, redirections, plan du site ;
7. retour arrière, étape par étape ;
8. sauvegarde quotidienne de la base et des fichiers, mises à jour de sécurité.

## Commits

`feat(import): ajoute la reprise des données`, `ci: ajoute le déploiement manuel`, `docs: décrit la mise en ligne`.
