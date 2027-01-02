# Mise en ligne

Guide de bascule en production (préparé et complété par les prompts 31, 33 et 38). Aucun secret ne figure dans ce document.

## 0. Version de la base de données

Relever la version exacte du serveur de base de données chez l'hébergeur avant de commencer :

```sql
SELECT VERSION();
```

Vérifier aussi l'accès SSH et le jeu de caractères (`utf8mb4` / `utf8mb4_unicode_ci`).

## 1. Positions Google Search Console avant la bascule

Avant toute modification en production :

1. Ouvrir **Google Search Console** sur la propriété du domaine actuel.
2. Exporter les performances (positions moyennes, clics, impressions, requêtes et pages principales sur les 3 et 12 derniers mois) ainsi que l'état d'indexation des pages actuelles.
3. Archiver ces exports hors du dépôt pour comparer le référencement après la bascule.

## 2. Sauvegarde préalable

1. Sauvegarder l'intégralité des fichiers de l'ancien site.
2. Exporter la base de données actuelle (fichier SQL récent stocké hors du dépôt Git).
3. Sauvegarder l'intégralité du dossier des CV de l'ancien site (`storage/data/careers/cv/`, stocké hors du dépôt Git).
4. Vérifier que les sauvegardes sont lisibles et faire un essai complet de restauration de l'export SQL sur une base temporaire.
5. Rappeler que l'export SQL et les CV contiennent des données personnelles : ils ne doivent jamais entrer dans Git ni être copiés dans le dépôt, et toute copie temporaire de travail sera supprimée après la reprise avec l'accord du client.

## 3. Variables d'environnement et secrets de déploiement

À définir côté serveur (noms uniquement, relevés dans `config/app.php`). Aucune valeur ne doit être reprise depuis le poste local.

### Application

- `APP_ENV` : valeur `production` (indispensable ; le défaut de secours est `production`).
- `APP_URL` : **obligatoire** — adresse canonique en `https` (sans barre finale ni `www`, ex. `https://primevisionsolutions.fr`), indispensable pour les redirections, le plan du site, les images de partage et les liens d'e-mails. En production, une valeur en `http` ou sur `localhost` écrit un avertissement dans `var/log/`.
- `APP_RELEASE` : **obligatoire** — identifiant de version (commit déployé), utilisé pour le cache long (1 an `immutable`) des fichiers statiques versionnés (`/assets/v…/`). Le déploiement manuel GitHub Actions (`.github/workflows/deploy.yml`) inscrit automatiquement l'identifiant du commit déployé ; ne la surcharger côté serveur qu'en cas de déploiement hors GitHub Actions ou de renouvellement forcé du cache.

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

### Secrets GitHub Actions (déploiement manuel SFTP, noms uniquement)

**Secrets** du dépôt GitHub (jamais dans un fichier). L'ancien site utilise déjà ces cinq noms : dans le même dépôt, il n'y a rien à ressaisir.

- `IONOS_HOST`
- `IONOS_PORT`
- `IONOS_USER`
- `IONOS_PASSWORD`
- `IONOS_KNOWN_HOSTS`

Une seule **variable** à créer (onglet *Variables*, pas *Secrets*) :

- `IONOS_NEW_SITE_DIR` : chemin du **nouveau dossier dédié**. La variable `IONOS_REMOTE_DIR` de l'ancien site reste inchangée ; l'envoi est refusé si les deux désignent le même dossier.

## 4. Hébergement, nouveau dossier et PHP

- Déployer le nouveau site dans un **nouveau dossier séparé** de l'ancien site, jamais par-dessus : l'ancien dossier et l'ancienne base restent intacts pour permettre une bascule et un retour arrière immédiats.
- Lors de la bascule, pointer la racine du domaine directement sur le dossier `public/` de ce nouveau dossier.
- PHP **8.5** actif (à confirmer dans l'espace client IONOS).
- Extensions PHP requises : `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium`, `zip`.
- Réglages recommandés :
  - `memory_limit` : `256M` (pour le traitement des grandes images) ;
  - `max_execution_time` : au moins `30` s (audit gratuit) ;
  - `upload_max_filesize = 8M` et `post_max_size = 10M` (déjà présents dans `public/.user.ini`, à confirmer chez l'hébergeur).
- Connexions sortantes autorisées sur les ports `80` et `443` (audit gratuit et fournisseurs d'IA).
- Droits d'écriture pour PHP sur `var/` (`cache/`, `log/`, `sessions/`, `storage/cv/`) et `public/media/`.
- Le workflow `.github/workflows/deploy.yml` (déclenché manuellement) envoie notamment `bin/`, `config/`, `data/`, `migrations/`, `public/` (hors `public/media/`), `src/`, `templates/`, `translations/`, `vendor/`, `composer.json` et `composer.lock`, et exclut toujours `.env`, `.env.local`, `var/`, `public/media/`, `docs/`, `reference/`, `design-elements/` et `tests/`. Les déploiements suivants ne touchent jamais à `public/media/` ni à `var/`.
- Vérifier que les fichiers et dossiers hors `public/` (`.env`, `.env.local`, `composer.json`, `var/`, `config/`, `data/`, `src/`) ne sont pas servis par le serveur web.

## 5. Copie de la base locale, reprise des données, images et comptes

La base de production reçoit une copie nettoyée de la base locale (avec les textes et ajouts faits dans le dashboard, sans comptes locaux, sans secrets IA chiffrés localement et sans données personnelles d'essai), complétée par la reprise des données réelles de l'ancien site :

1. **Exporter la base locale** (sur le poste local, vers un dossier situé **hors du dépôt Git**) :
   ```bash
   php bin/console app:export:production --output-dir=/chemin/hors-depot/export-prod
   ```
   - Examiner le rapport affiché : vérifier les contenus signalés comme essais (brouillons, titres de test, adresses `localhost` ou `.test`, coordonnées provisoires, `chatbot.enabled` actif sans fournisseur exporté), les corriger dans le dashboard local si nécessaire, puis relancer l'export.
   - La commande écrit `production-export.sql` et `production-media.txt` sans modifier la base locale ni supprimer aucun fichier de `public/media/`.
2. **Importer l'export dans une base de production neuve et vide** (distincte de la base de l'ancien site), en `utf8mb4` :
   ```bash
   mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p "$DB_NAME" < /chemin/hors-depot/export-prod/production-export.sql
   ```
3. **Vérifier les migrations** par SSH depuis la racine du nouveau dossier sur le serveur :
   ```bash
   php bin/console migrate
   ```
   > **Attention : n'exécuter aucun `app:seed:*` ni `app:import:articles`, `app:import:job-offers` ou `app:import:english-data` en production.** L'export local contient déjà les contenus retenus ; relancer ces commandes recréerait du contenu supprimé depuis le dashboard.
4. **Envoyer une seule fois les images téléversées** : envoyer à la main par SFTP, dans `public/media/` du nouveau dossier serveur (en conservant l'arborescence `AAAA/MM/…`), **uniquement** les fichiers et variantes listés dans `production-media.txt` produit à l'étape 1.
5. **Créer les comptes et activer la double authentification** : créer **au moins deux comptes administrateur** (si le seul administrateur perd son téléphone, personne ne peut réinitialiser sa double authentification), puis se connecter au dashboard pour activer la double authentification (TOTP) sur chaque compte :
   ```bash
   php bin/console app:account:create
   ```
6. **Reprendre les demandes, candidatures (avec CV) et abonnés de l'ancien site** :
   - Disposer hors du dépôt et hors de `public/` d'une base contenant l'export SQL récent de l'ancien site (ou des identifiants de lecture de l'ancienne base) et d'une copie du dossier des CV (`storage/data/careers/cv/`).
   - Lancer d'abord **à blanc** (mode par défaut, aucune écriture, seconde connexion forcée en lecture seule) et contrôler le rapport (lignes lues, à écrire, ignorées et motifs ; CV attendus, prêts à copier, introuvables) :
     ```bash
     LEGACY_DB_PASSWORD='...' php bin/console app:import:legacy \
       --db-host=... --db-port=3306 --db-name=... --db-user=... \
       --cv-dir=/chemin/hors-depot/careers/cv
     ```
   - Lancer ensuite l'écriture réelle avec `--execute` (la commande est idempotente et peut être relancée sans doublon ; les jetons newsletter sont transformés en empreintes SHA-256 pour que les anciens liens de confirmation et de désinscription continuent de fonctionner) :
     ```bash
     LEGACY_DB_PASSWORD='...' php bin/console app:import:legacy \
       --db-host=... --db-port=3306 --db-name=... --db-user=... \
       --cv-dir=/chemin/hors-depot/careers/cv \
       --execute
     ```
7. **Reconstruire l'index du chatbot** :
   ```bash
   php bin/console app:chatbot:index
   ```
8. Après validation et avec l'accord du client, supprimer l'export SQL temporaire et la copie temporaire du dossier des CV utilisés pour la reprise.

## 6. Essai sur une adresse de préparation

Avant la bascule publique :

- Pointer un sous-domaine ou une adresse de préparation sur le nouveau `public/`, **protégée par mot de passe** (authentification HTTP serveur) et en **`noindex`** (vérifier `APP_ENV=production`, `APP_URL`, variables d'environnement).
- Parcourir les pages principales, le blog, les réalisations, les offres, les simulateurs et l'audit gratuit, en français et en anglais (`?lang=en`).
- Tester un envoi de formulaire, la réception d'e-mail, la connexion au dashboard (Turnstile + mot de passe + code 2FA), la consultation d'un CV repris et le téléchargement PDF.
- Dans `/admin/chatbot`, saisir la clé d'API du vrai fournisseur d'IA (les clés locales ne sont pas exportées), lancer le bouton « Tester », activer le chatbot et **essayer une conversation complète en français et en anglais avec le vrai fournisseur**. Désactiver le chatbot si aucun fournisseur réel n'est retenu pour l'ouverture.

## 7. Bascule et contrôles après la bascule

Retirer la protection HTTP et le `noindex` propres à l'adresse de préparation, basculer le domaine principal sur le nouveau `public/` (et, si une demande a pu arriver sur l'ancien site pendant la fenêtre de bascule, relancer une passe idempotente de `app:import:legacy --execute`), puis contrôler immédiatement :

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

## 8. Retour arrière sans perte de demandes

En cas d'anomalie bloquante après la bascule :

1. **Repointer immédiatement le domaine** sur le dossier `public/` de l'ancien site (resté intact dans son dossier séparé, connecté à son ancienne base restée en lecture seule pendant la reprise).
2. **Vérifier l'ancien site** : disponibilité des pages principales, envoi du formulaire de contact et réception des e-mails.
3. **Conserver toutes les demandes reçues entre-temps sur le nouveau site** : ne jamais supprimer ni écraser la nouvelle base ni `var/storage/cv/` avant d'avoir relevé les entrées reçues entre l'heure de la bascule et celle du retour arrière :
   - exporter en CSV depuis `/admin/demandes/export`, `/admin/candidatures/export` et `/admin/newsletter/export` (ou extraire en SQL les lignes de `lead`, `job_application` et `newsletter_subscriber` dont `created_at` est postérieur à l'heure de la bascule) ;
   - récupérer dans `var/storage/cv/` du nouveau dossier les fichiers CV reçus pendant cet intervalle ;
   - traiter directement ces demandes ou les réinsérer avant la prochaine bascule (au prochain passage sur le nouveau site, la nouvelle base les contient déjà et `app:import:legacy` n'y créera aucun doublon).
4. **Diagnostiquer** : consulter les journaux dans `var/log/` du nouveau site et corriger l'anomalie sur l'adresse de préparation avant de planifier une nouvelle bascule.

## 9. Sauvegardes et maintenance

- Planifier une sauvegarde **quotidienne** de la base de données et des fichiers utilisateurs (`public/media/`, `var/storage/cv/`).
- Conserver une copie chiffrée hors du serveur d'hébergement et tester périodiquement la restauration.
- Conserver une sauvegarde séparée de `TOTP_ENCRYPTION_KEY`, `AI_ENCRYPTION_KEY`, `AUDIT_SIGNING_KEY` et `APP_SECRET`.
- Suivre les mises à jour de sécurité de PHP, de la base de données et des dépendances Composer.
