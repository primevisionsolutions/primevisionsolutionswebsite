# Mise en ligne

Guide de bascule en production (préparé pour le prompt 31, complété par le prompt 33). Aucun secret ne figure dans ce document.

## 0. Version de la base de données

Relever la version exacte du serveur de base de données chez l'hébergeur avant de commencer :

```sql
SELECT VERSION();
```

Vérifier aussi l'accès SSH et le jeu de caractères (`utf8mb4` / `utf8mb4_unicode_ci`).

## 1. Sauvegarde préalable

1. Sauvegarder l'intégralité des fichiers de l'ancien site.
2. Exporter la base de données actuelle (fichier SQL stocké hors du dépôt Git).
3. Vérifier que la sauvegarde est lisible et faire un essai de restauration sur une base temporaire.

## 2. Variables d'environnement

À définir côté serveur (noms uniquement, relevés dans `config/app.php`). Aucune valeur ne doit être reprise depuis le poste local.

### Application

- `APP_ENV` : valeur `production` (indispensable ; le défaut de secours est `production`).
- `APP_URL` : **obligatoire** — adresse canonique en `https` (sans barre finale ni `www`, ex. `https://primevisionsolutions.fr`), indispensable pour les redirections, le plan du site, les images de partage et les liens d'e-mails. En production, une valeur en `http` ou sur `localhost` écrit un avertissement dans `var/log/`.
- `APP_RELEASE` : **obligatoire** — identifiant court de version (commit déployé), utilisé pour le cache long (1 an `immutable`) des fichiers statiques versionnés (`/assets/v…/`).

### Clés secrètes (chacune différente du poste local)

- `APP_SECRET`
- `AUDIT_SIGNING_KEY` (64 caractères hexadécimaux)
- `TOTP_ENCRYPTION_KEY` (64 caractères hexadécimaux — à sauvegarder en lieu sûr : en cas de perte, toutes les doubles authentifications sont à refaire)
- `AI_ENCRYPTION_KEY` (64 caractères hexadécimaux)

### Base de données

- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASSWORD`

### SMTP

- `SMTP_HOST`
- `SMTP_PORT`
- `SMTP_USER`
- `SMTP_PASSWORD`
- `MAILER_FROM`

### Turnstile

- `TURNSTILE_SITE_KEY`
- `TURNSTILE_SECRET`

> **Important : en production, sans `TURNSTILE_SITE_KEY` ni `TURNSTILE_SECRET`, aucun formulaire ne part et la connexion au dashboard est refusée.**

## 3. Hébergement et PHP

- Pointer la racine du domaine directement sur le dossier `public/`.
- PHP **8.5** actif (à confirmer dans l'espace client IONOS).
- Extensions PHP requises : `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium`, `zip`.
- Réglages recommandés :
  - `memory_limit` : `256M` (pour le traitement des grandes images) ;
  - `max_execution_time` : au moins `30` s (audit gratuit) ;
  - `upload_max_filesize = 8M` et `post_max_size = 10M` (déjà présents dans `public/.user.ini`, à confirmer chez l'hébergeur).
- Connexions sortantes autorisées sur les ports `80` et `443` (audit gratuit).
- Droits d'écriture pour PHP sur `var/` (`cache/`, `log/`, `sessions/`, `storage/cv/`) et `public/media/`.
- Envoyer le dossier `data/` sur le serveur (hors `public/`, comme `config/` et `src/`), car `app:import:articles`, `app:import:job-offers` et `app:import:english-data` le lisent.
- Vérifier que les fichiers et dossiers hors `public/` (`.env`, `.env.local`, `composer.json`, `var/`, `config/`, `data/`, `src/`) ne sont pas servis par le serveur web.

## 4. Migrations, reprise des données et comptes

Par SSH, depuis la racine du projet :

1. Exécuter les migrations (inclut la migration `0012_redirections_anciennes_adresses.php` pour les neuf redirections 301) :
   ```bash
   php bin/console migrate
   ```
2. Lancer la reprise des données si prévue (prompt 31), d'abord à blanc puis avec `--execute`.
3. Lancer les commandes de peuplement nécessaires (`app:seed:*`) si la base est vierge.
4. Reprendre les dix articles en ligne de la production (à lancer **uniquement à la première mise en ligne**, après `app:seed:articles` ; elle lit `data/articles-prod/` et, relancée plus tard, recréerait un article supprimé depuis le dashboard) :
   ```bash
   php bin/console app:import:articles
   ```
5. Reprendre les sept offres d'emploi en ligne de la production (à lancer **uniquement à la première mise en ligne**, après `app:seed:job-offers` ; elle lit `data/offres-prod/` et, relancée plus tard, recréerait une offre supprimée depuis le dashboard) :
   ```bash
   php bin/console app:import:job-offers
   ```
6. Importer les traductions anglaises des formules, réalisations et médias (idempotente, n'écrase aucune modification du dashboard ; lit `data/traductions-en/`), synchroniser les défauts SEO non personnalisés puis reconstruire l'index du chatbot :
   ```bash
   php bin/console app:import:english-data
   php bin/console app:seo:sync-content
   php bin/console app:chatbot:index
   ```
7. Créer **au moins deux comptes administrateur** (si le seul administrateur perd son téléphone, personne ne peut réinitialiser sa double authentification) et activer la double authentification.

## 5. Essai sur une adresse de préparation

Avant la bascule publique :

- Tester sur une adresse de préparation protégée par mot de passe et en `noindex` (vérifier `APP_ENV`, `APP_URL`, base dédiée ou copie).
- Parcourir les pages principales, le blog, les réalisations, les offres, les simulateurs et l'audit gratuit.
- Tester un envoi de formulaire, la réception d'e-mail, la connexion au dashboard (avec 2FA) et le téléchargement PDF.

## 6. Bascule et contrôles après la bascule

Basculer le domaine sur `public/`, puis contrôler immédiatement :

- [ ] `/.env.local`, `/.env`, `/composer.json` et `/var/` répondent **404**.
- [ ] Les requêtes en `http://` et avec `www.` sont redirigées en **301** vers `https://` sans `www`.
- [ ] L'en-tête `X-Powered-By` est absent des réponses HTTP.
- [ ] Les neuf anciennes adresses (Q16 et B4) répondent **301** vers leur destination :
  - `/agence-web-paris` → `/creation-site-web`
  - `/creation-site-internet-architecte` → `/creation-site-web`
  - `/creation-site-internet-restaurant` → `/creation-site-web`
  - `/chatbot-ia-garage-automobile` → `/chatbot-ia-et-automatisation`
  - `/logiciel-sur-mesure-cabinet-medical` → `/application-sur-mesure`
  - `/blog/combien-coute-chatbot-ia-pme` → `/chatbot-ia-et-automatisation`
  - `/blog/flutter-ou-react-native-application-mobile` → `/developpement-application-mobile-ios-android`
  - `/blog/site-vitrine-ou-site-ecommerce` → `/creation-boutique-en-ligne`
  - `/blog/wordpress-ou-site-sur-mesure-pme` → `/creation-site-web`
- [ ] Aucune de ces neuf adresses ne figure dans `/sitemap.xml`.
- [ ] Les pages principales, `/sitemap.xml`, `/robots.txt` et `/.well-known/security.txt` répondent **200**.
- [ ] Le plan du site `/sitemap.xml` est soumis dans **Google Search Console** (et les positions avant bascule sont archivées).
- [ ] La compression HTTP (`Content-Encoding: gzip` ou `br`) est active sur HTML, CSS, JS, JSON et SVG.
- [ ] Les en-têtes `Cache-Control` sont présents : `max-age=31536000, immutable` sur `/media/` et `/assets/v…/`, `max-age=604800` sur `/assets/` servi sans version.
- [ ] `/assets/img/og-image.png` et `/assets/img/logo-full.png` redirigent en **301** vers `/assets/images/partage/og-defaut.png` et `/assets/images/logo/logo-couleur.png`.
- [ ] Un envoi du formulaire de contact aboutit et l'e-mail est bien reçu (vérification Turnstile active).
- [ ] La connexion au dashboard fonctionne (Turnstile + mot de passe + code 2FA).
- [ ] Le chatbot reste **désactivé** tant qu'aucun fournisseur IA n'a été configuré et essayé.

## 7. Retour arrière

En cas d'anomalie bloquante après la bascule :

1. Repasser le domaine sur la racine de l'ancien site.
2. Si la base a été modifiée de façon incompatible, restaurer l'export SQL sauvegardé à l'étape 1.
3. Vérifier la disponibilité des pages principales, du formulaire de contact et des e-mails.
4. Consulter les journaux dans `var/log/` avant de planifier une nouvelle tentative.

## 8. Sauvegardes et maintenance

- Planifier une sauvegarde **quotidienne** de la base de données et des fichiers utilisateurs (`public/media/`, `var/storage/cv/`).
- Conserver une copie chiffrée hors du serveur d'hébergement et tester périodiquement la restauration.
- Conserver une sauvegarde séparée de `TOTP_ENCRYPTION_KEY`, `AI_ENCRYPTION_KEY`, `AUDIT_SIGNING_KEY` et `APP_SECRET`.
- Suivre les mises à jour de sécurité de PHP, de la base de données et des dépendances Composer.
