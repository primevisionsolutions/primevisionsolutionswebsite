# Questions et décisions ouvertes

L’agent lit ce fichier avant chaque prompt. Un point **bloquant** non résolu arrête le prompt concerné.
Le client répond dans la colonne « Réponse ».

## Bloquants

| N° | Question | Bloque | Réponse |
|---|---|---|---|
| B1 | **Polices.** Outfit, Manrope, Playfair Display, Space Grotesk et Nunito manquent dans le projet et doivent être hébergées par le site | 02, 27 | **Accordé le 2026-12-29** : l’agent les télécharge depuis Google Fonts, selon les prompts 02 et 27 |
| B2 | **Pages sans maquette** : `/about`, `/equipe/{slug}`, `/demo-ia`, `/mentions-legales`, `/confidentialite`, page 404, `/newsletter`, pages ajoutées `/{slug}`, bandeau des cookies | 29 | |
| B3 | **Écran du code à six chiffres** et activation de la double authentification : absents de la maquette du dashboard | 02 et 05, pour ces écrans seulement | **Résolu le 2026-12-29** : maquette validée, `reference/maquettes/01b-double-authentification/`. Saisie du code au prompt 02, activation, désactivation et réinitialisation au prompt 05 |
| B4 | **Quatre articles** existent dans le code actuel mais pas dans la maquette du blog : `combien-coute-chatbot-ia-pme`, `flutter-ou-react-native-application-mobile`, `site-vitrine-ou-site-ecommerce`, `wordpress-ou-site-sur-mesure-pme`. Les réécrire, ou les rediriger vers un article proche ? | 31 | |
| B5 | **PHP 8.5** est-il disponible sur l’offre IONOS utilisée ? À vérifier dans l’espace client | 31 | |
| B6 | **Informations légales** : forme juridique, capital, RCS, responsable de publication | 29 | |
| B7 | Accès **SMTP**, clés **Turnstile** et **`TOTP_ENCRYPTION_KEY`** (64 caractères hexadécimaux, soit 32 octets) : à saisir par le client dans `.env.local` (pour `TOTP_ENCRYPTION_KEY`, avant le prompt 05), puis en production. La clé `TOTP_ENCRYPTION_KEY` doit être sauvegardée : si elle est perdue, toutes les doubles authentifications sont à refaire | 05, 30 | |
| B8 | **Poste local et hébergement.** Le PHP 8.5 de Laragon n’a pas de `php.ini` : activer `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium`, `zip`. Chez IONOS : accès SSH et version exacte de la base à confirmer. Le client pense avoir « MariaDB 8 », numéro qui n’existe pas : c’est MySQL 8 ou MariaDB 10 ou 11. Le SQL prévu fonctionne sur les deux | 31 | **Poste local résolu le 2026-12-29** : extensions PHP 8.5.12 actives (dont `zip`), MySQL 8.4.3 local, base `refonte_primevision` (`127.0.0.1:3306`, `utf8mb4_unicode_ci`). **Reste ouvert pour IONOS** (accès SSH et version exacte de la base), bloque uniquement le prompt 31 |

## Propositions appliquées, sauf avis contraire

| N° | Sujet | Proposition |
|---|---|---|
| P1 | Formulaires du dashboard absents de la maquette (images, réalisations, offres, textes par section, prix) | Même écran que « Écrire un article » : champs à gauche, publication à droite. Champs, boutons et espacements existants, rien de nouveau |
| P2 | Messages de confirmation et d’erreur | Textes de `05-REGLES-METIER.md`, modifiables ensuite |
| P3 | Pied de page : « Photos Unsplash, en attendant les nôtres. » | Phrase retirée : les images ont été remplacées |
| P4 | Anglais et italien | Boutons de langue masqués tant que la langue n’est pas active. Ouverture en français |
| P5 | Demandes issues du bas des pages | Enregistrées comme celles de `/contact`, avec le service de la page |
| P6 | Statuts de candidature | Les cinq statuts de la maquette remplacent les sept actuels |
| P7 | Commentaires de maquette visibles dans deux pages | Accueil : « Quatre concepts imaginés pour cette maquette. Vos réalisations prendront leur place. » devient « Quatre concepts imaginés par notre équipe. ». Site web : « Atelier Linden est une entreprise imaginée pour cette maquette. » devient « Atelier Linden est une entreprise imaginée. ». Le bloc des logos est masqué |
| P8 | Sept articles et quatre offres sans texte complet dans les maquettes | Créés en brouillon, à compléter dans le dashboard. Leurs pages répondent 404 tant qu’ils ne sont pas publiés |
| P9 | Deux écarts sur les avantages entre `12-tarifs` et les pages `04`/`08` (validé le 2026-12-29) | `12-tarifs` fait foi : `web` / « Professionnel » garde 3 avantages (sans « Les statistiques de visites ») et `ux` / « Maquettes » garde « Le parcours, sur téléphone et ordinateur ». Les pages 04 et 08 affichent les textes du catalogue |

## À confirmer avant la mise en ligne

| N° | Sujet |
|---|---|
| C1 | Avantages annoncés dans les offres d’emploi : matériel, mutuelle, titres-restaurant, télétravail |
| C2 | Textes des offres et des articles rédigés pour les maquettes |
| C3 | Délais annoncés : réponse, durée des projets |
| C4 | Partie juridique de l’article sur la boutique en ligne |
| C5 | Images 28, 29, 30, 33 et 34 à remplacer, image 54 à relire |
| C6 | Photo d’équipe et logos de clients |
| C7 | Espace vide sur une vue de la page application, bouton de l’en-tête coupé sur petite tablette, formulation des modifications incluses sur `/services` |
| C8 | `APP_ENV=production` doit être défini sur le serveur, car `.env` contient `APP_ENV=local` |
| C9 | Valeur de `memory_limit` chez IONOS, pour le traitement des grandes images. Viser 256 Mo : à 128 Mo, une photo de téléphone de 12 millions de pixels prise en portrait est refusée |
| C10 | Créer au moins deux comptes administrateur : si le seul administrateur perd son téléphone, personne ne peut réinitialiser sa double authentification |

## Questions posées par l’agent

| Date | N° | Question | Décision |
|---|---|---|---|
| 2026-12-30 | Q1 | Turnstile sans clé secrète (`TurnstileVerifier` acceptait hors `production` sans journaliser ; `SharedModule` mettait `local` par défaut) | **A** : sans clé secrète, accepter uniquement si `APP_ENV === 'local'` avec avertissement dans `Logger` ; refuser et journaliser une erreur ailleurs. Défaut dans `SharedModule` : `production`. Remplace la règle du prompt 00. |
| 2026-12-30 | Q2 | Adaptations noyau pour 2FA et limitation (`RouteCollector`, `RateLimiter`, `ClientKey`, `LoginLimiter`) | **A modifiée** : 1) ajouter uniquement `/admin/connexion/code` à `PUBLIC_ADMIN_PATHS` ; annulation par POST sur `/admin/connexion/code` (second formulaire CSRF) ; `/admin/deconnexion` en POST rôle `Editor`. 2) `RateLimiter` garde `consume()` intact et ajoute `release()` et `clear()`. 3) `LoginLimiter` appelle `consume()` avant vérification (Turnstile vérifié avant `consume()`), `release()` après mot de passe valide si 2FA requise, `clear()` à la connexion complète ; `ClientKey::fromAccount()` normalise l’e-mail. |
| 2026-12-30 | Q3 | Route `/admin` avant le prompt 03 et liaison d’`ActivityLogger` au compte courant | **A précisée** : 1) créer dès maintenant `src/Dashboard/Controller/Admin/HomeController.php` et `templates/admin/home.html.php` (coque + titre « Tableau de bord », rôle `Editor`), complétés au prompt 03. 2) créer `src/Account/Contract/CurrentAccountInterface.php` (`id(): ?int`), implémentée par `CurrentAccount`, injectée dans `ActivityLogger` ; aucune donnée personnelle dans `target`/`context`. |
| 2026-12-30 | Q4 | Pagination des listes à 50 lignes (`follow-up`, `newsletter`) absente de la maquette | **A précisée** : `<nav>` avec nom accessible, liens `.admin-link` « Précédent » / « Suivant » encadrant « Page X sur Y » (affiché seulement si > 50 lignes), paramètre `?page=` conservant filtre et recherche, page invalide ramenée à la borne la plus proche, changement de filtre/recherche revient à la page 1, ouverture d’une fiche conserve filtre/recherche/page. |
| 2026-12-30 | Q5 | Contrats de lecture inter-modules pour `Dashboard` (`ActivityOverview`, pastilles du menu) | **A précisée** : trois interfaces courtes `LeadStatsInterface`, `ApplicationStatsInterface`, `SubscriberStatsInterface` ; pastilles limitées au statut « Nouvelle » ; aucune requête SQL à la construction d’`AdminViewHelper` (comptage dans `admin_menu` une fois le compte connu) ; « À traiter » = 6 lignes mélangées (nouvelles d’abord, puis plus récentes) ; articles/réalisations/offres à 0 jusqu’au prompt 04. |
| 2026-12-30 | Q6 | E-mail de réinscription newsletter, export CSV candidatures/newsletter, notes candidatures, fiche abonné et suppression CV | **A précisée** : 1) `NewsletterMailer.php` + gabarits `newsletter_confirm.{html,txt}.php` (textes dans `config/content/emails.php`, lien `APP_URL/newsletter?a=confirm&t=…`, 404 jusqu’au prompt 29) ; réinscription = nouveau jeton (empreinte SHA-256), statut « En attente », `consent_at` vide, délai 10 min via `last_sent_at` (7 jours calculés depuis `last_sent_at`), échec = « En attente » sans bloquer un nouvel essai. 2) Exports CSV complets `/admin/demandes/export`, `/admin/candidatures/export` (jamais le nom de stockage du CV), `/admin/newsletter/export` (confirmés seuls), rôle `Editor`, journalisés. 3) Sur candidature : « Enregistrer la note » et « Ouvrir le CV » en `.admin-btn--secondary`, sans champ « Expérience », suppression définitive (CV + ligne) réservée `Admin`. 4) Fiche `/admin/newsletter/{id}` en lecture seule avec actions par statut et suppression `Admin`. |
| 2026-12-30 | Q7 | Éditeur d’article et position des 8 types de blocs (`17-article-a/b/c`) | **A modifiée** : pas de section séparée. Le contenu d’un article est une suite ordonnée de zones de texte (`contentEditable`) et de blocs complémentaires (`callout`, `terms`, `table`, `faq`) à leur position exacte ; barre unique de 4 boutons (`Titre` alterne `p`/`h2`/`h3`, `Gras`, `Liste`, `Annuler`) ; 4 boutons secondaires sous l’éditeur insérant au curseur (coupe entre deux paragraphes) ou à la fin ; chaque bloc complémentaire a ses champs et « Monter », « Descendre », « Retirer ». `HtmlSanitizer` convertit `b`→`strong`, `i`→`em`, texte nu/`div`→`p`, garde les liens validés par `SafeUrl`. Premier `<p>` avant premier `<h2>` stylé en introduction au prompt 21 (pas un 9e bloc). Repères `[prix:…]`/`[contact:…]` conservés tels quels et validés par `src/Content/Contract/TokenValidatorInterface.php` (y compris dans les tableaux). Contenu absent du POST → garde l’ancien ; type inconnu refusé. Fichier autorisé : `public/assets/js/admin/block-editor.js` et partiels dans `templates/admin/publish/`. |
| 2026-12-30 | Q8 | Routes des rubriques de publication et téléversement `/admin/medias` | **A précisée** : `GET`/`POST` sur `/nouveau` et `/{id}` avec noms de routes `admin_<rubrique>_index`, `_new`, `_create`, `_edit`, `_update`, rôle `Editor` ; « Supprimer » exige `Admin` (affichage et serveur). `/admin/medias` : `POST` seulement avec CSRF, pas de liste ni médiathèque ; `media-picker.js` envoie, affiche, permet de saisir le texte alternatif et de retirer l’image sans supprimer le fichier serveur. |
| 2026-12-30 | Q9 | Pages principales et slugs réservés (`D.pag`) | **A** : les 8 pages principales exactes de `D.pag` vont dans `src/Page/Enum/MainPage.php` (lignes non cliquables tant que `admin_content_index` n’existe pas). Vérification des slugs réservés contre `docs/01-ANALYSE-TECHNIQUE.md`, les préfixes (`admin`, `blog`, `realisations`, `carrieres`, `equipe`, `assets`, `media`) et les autres pages ajoutées. |
| 2026-12-30 | Q10 | Compteurs « En ligne aujourd’hui » et contrôle « Équipe et logos » sur l’accueil | **A** : compteurs limités à ce qui est réellement en ligne (`status = published` et `published_at <= UTC_TIMESTAMP()`, offres fermées exclues). « Équipe et logos » vert seulement si ≥ 1 personne ET ≥ 1 logo visibles ; textes adaptés selon ce qui manque. Précisions : « Programmé » n’est pas stocké en base (publié + date future) ; onglets de langue ne montrent et n’enregistrent que leurs propres champs (champs communs dans FR uniquement, alt traduit) ; redirections sans chaîne créées seulement pour un contenu en ligne ou déjà mis en ligne ; verrouillage optimiste gardant la saisie affichée en cas de conflit ; `author_id` facultatif créé dès la migration et relié à Équipe au dernier commit ; migration unique `0005_publier.php` ; arrêt et relecture après le commit des articles. |
