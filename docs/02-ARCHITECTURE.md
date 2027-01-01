# 2. Architecture technique

## Technologies retenues

**PHP natif, sans framework**, à la demande du client (2026-12-29). Le projet a son propre noyau, petit et documenté, dans `src/Core/`.

| Rôle | Choix | Pourquoi |
|---|---|---|
| Langage | PHP 8.5 | Demandé au départ du projet |
| Noyau | Classes du projet, `src/Core/` | Routeur, requête, réponse, conteneur, sessions, vues |
| Base de données | MySQL 8 ou MariaDB 10.6 et plus, PDO natif | Le SQL fonctionne sur les deux ; version de l’hébergeur à confirmer (B8) |
| Schéma | Migrations numérotées, `bin/console migrate` | Base versionnée, jamais créée par le site |
| Pages | Gabarits PHP et classe `View` | Aucun langage de gabarit à installer |
| CSS et JavaScript | CSS et modules JavaScript natifs | Aucun Node ni étape de construction |
| Réglages et textes d’origine | Fichiers PHP qui rendent un tableau | Aucun lecteur YAML nécessaire |
| Connexion | Sessions PHP, `password_hash`, TOTP (RFC 6238) écrit dans le projet | Fonctions natives éprouvées |
| Nettoyage HTML | Liste blanche avec `Dom\HTMLDocument` | Analyseur HTML natif depuis PHP 8.4 |
| Anti-abus | Table en base, Cloudflare Turnstile | Même protection qu’aujourd’hui |
| Chargement des classes | Composer, PSR-4 `App\` vers `src/` | Standard de PHP |

Trois bibliothèques seulement, car les réécrire serait long et risqué :

| Bibliothèque | Version | Usage |
|---|---|---|
| `phpmailer/phpmailer` | 7 | Envoi SMTP |
| `dompdf/dompdf` | 3 | PDF de l’estimation et de l’audit |
| `endroid/qr-code` | 6 | Activation de la double authentification |

Versions et compatibilité avec PHP 8.5 vérifiées dans Packagist le 2026-12-29. Aucune autre dépendance sans accord. Pour les tests seulement, au prompt 30 : `phpunit/phpunit` et `phpstan/phpstan`.

## Principe : un module par fonctionnalité

Chaque dossier de `src/` est un module. Il contient tout ce qui concerne sa fonctionnalité et rien d’autre. Ajouter une fonctionnalité revient à ajouter un dossier.

```
refonte-primevisionsolutions/
├── AGENTS.md                     règles de travail de l’agent
├── bin/console
├── config/
│   ├── app.php                   réglages généraux, lus depuis l’environnement
│   ├── modules.php               liste ordonnée des modules actifs
│   ├── rate_limits.php           limites d’envoi
│   ├── security.php              en-têtes et CSP
│   └── content/                  schéma des textes modifiables, un fichier par page
├── docs/                         ce dossier
├── migrations/
├── public/                       seul dossier visible depuis internet
│   ├── index.php                 unique point d’entrée PHP
│   ├── .htaccess
│   ├── media/                    images téléversées, hors Git
│   └── assets/
│       ├── fonts/                polices hébergées par le site
│       ├── images/               images validées, par page
│       ├── js/
│       │   ├── site.js           point d’entrée du site
│       │   ├── admin.js          point d’entrée du dashboard
│       │   ├── motion/           moteur d’animation commun
│       │   ├── components/       menu, FAQ, formulaires, pause
│       │   └── modules/          un fichier par bloc interactif
│       └── styles/
│           ├── tokens.css        couleurs, polices, formes
│           ├── base.css          remise à zéro, typographie
│           ├── layout.css        en-tête, pied de page, grille
│           ├── components.css    boutons, cartes, champs, FAQ
│           ├── motion.css        animations communes
│           ├── pages/            un fichier par page
│           └── admin/            styles du dashboard
├── reference/                    maquettes et ancien site, lecture seule, hors Git
├── src/
│   ├── Core/                     noyau technique, sans règle métier
│   ├── Shared/                   outils communs à tous les modules (dont Pdf/PdfRenderer)
│   ├── Content/                  textes et images modifiables
│   ├── Settings/                 coordonnées, options d’affichage
│   ├── Localization/             langues
│   ├── Media/                    images téléversées
│   ├── Account/                  comptes, connexion, double authentification
│   ├── Activity/                 journal des actions
│   ├── Catalog/                  services, formules, prix
│   ├── Lead/                     demandes de devis, toutes sources
│   ├── Estimate/                 simulateurs et configurateur
│   ├── SiteAudit/                audit gratuit
│   ├── Portfolio/                réalisations
│   ├── Blog/                     articles
│   ├── Career/                   offres et candidatures
│   ├── Team/                     équipe et auteurs
│   ├── ClientLogo/               logos clients
│   ├── Newsletter/               inscriptions
│   ├── Page/                     pages publiques et pages ajoutées
│   ├── Seo/                      plan du site, balises, redirections
│   ├── Chatbot/                  contrat seulement, développement ultérieur
│   └── Dashboard/                accueil et navigation du dashboard
├── templates/
│   ├── site/                     layout, partials, components, pages
│   ├── admin/                    layout, components, un dossier par module
│   ├── email/
│   └── pdf/
├── tests/                        vide jusqu’à la phase de tests
├── translations/                 textes de l’interface du dashboard
└── var/                          cache, journaux, sessions, CV, hors Git
```

### Contenu d’un module

```
src/Blog/
├── Contract/        interfaces utilisables par les autres modules
├── Controller/      Site/ et Admin/
├── Dto/             données d’entrée validées
├── Entity/
├── Enum/
├── Form/            lecture et contrôle d’une requête, vers un DTO
├── Middleware/
├── Repository/
├── Service/
├── View/            fonctions offertes aux gabarits
└── BlogModule.php   services, routes, commandes du module
```

Un sous-dossier n’est créé que s’il contient au moins un fichier.

### Règles de dépendance

1. Un module n’utilise un autre module qu’à travers son dossier `Contract/`, ses `Enum/` ou ses `Entity/`. Jamais ses services concrets, dépôts ou contrôleurs.
2. `Core/` ne dépend de rien. `Shared/` ne dépend que de `Core/`.
3. Un contrôleur lit la requête, appelle un service, rend une réponse. Aucun calcul, aucune requête SQL.
4. Aucune requête SQL hors d’un `Repository/`.
5. Aucun appel à un service dans un gabarit, sauf les fonctions de vue documentées plus bas.

### SOLID, concrètement

| Principe | Application |
|---|---|
| Responsabilité unique | Une classe, un rôle. Au-delà de 250 lignes, elle est découpée |
| Ouvert à l’extension | Un critère d’audit, une source de demande ou une section du plan du site s’ajoute par une nouvelle classe étiquetée dans le module, sans modifier l’existant |
| Substitution | Toute implémentation respecte exactement le contrat de son interface |
| Interfaces ciblées | Interfaces courtes dans `Contract/` |
| Inversion des dépendances | Les services reçoivent des interfaces par leur constructeur |

## Le noyau

Toutes ces signatures sont fixées. L’agent ne les change pas sans accord.

```php
namespace App\Core;
interface ModuleInterface {
    public function register(Container $container): void;   // services et étiquettes
    public function routes(RouteCollector $routes): void;
}

final class Container {                                      // construction automatique par les types du constructeur
    public function bind(string $interface, string $class): void;
    public function factory(string $id, \Closure $factory): void;  // reçoit le conteneur
    public function tag(string $interface, string ...$classes): void;
    public function get(string $id): object;                 // toujours la même instance
    /** @return list<object> */
    public function tagged(string $interface): array;
}

final class RouteCollector {
    /** @param list<string> $methods  @param array{0: class-string, 1: string} $handler */
    public function add(string $name, array $methods, string $path, array $handler,
        ?AccountRole $role = null, int $priority = 0): void;
}

interface MiddlewareInterface {
    public function process(Request $request, \Closure $next): Response;
}

interface ViewHelperInterface {
    /** @return array<string, \Closure> nom de la fonction => traitement */
    public function functions(): array;
}

interface CommandInterface {
    public function name(): string;
    public function description(): string;
    /** @param list<string> $arguments */
    public function run(array $arguments, ConsoleOutput $output): int;
}
```

`AccountRole` est la seule énumération métier que le noyau connaît : elle est rangée dans `App\Core\Security\AccountRole`.

- **Une requête** : `public/index.php` crée le noyau, qui passe par les filtres, dans cet ordre : en-têtes de sécurité, erreurs, redirections, session, langue, droits d’accès, CSRF. Cette liste est écrite dans `config/app.php`. Un filtre pas encore développé (langue, droits d’accès, redirections) y est ajouté par le prompt qui le crée. Le routeur trouve la route avant les droits d’accès ; à la fin, il appelle le contrôleur, qui rend une `Response`.
- **Routes** : `/blog/{slug}`. Un paramètre accepte `[a-z0-9-]+`, sauf format indiqué : `{id:\d+}`. La plus grande priorité gagne ; `/{slug}` a la priorité −100. Méthode non permise : 405. Une route `/admin` sans rôle est refusée au démarrage, sauf la connexion.
- **Modules** : chacun a une classe `<Nom>Module.php`, inscrite dans `config/modules.php`. Commandes et fonctions de vue sont des étiquettes : `CommandInterface`, `ViewHelperInterface`.
- **Entités** : classes simples, sans héritage. Seul le dépôt les lit et les écrit, avec des requêtes préparées et une méthode privée `hydrate(array $row)`. Une écriture dans plusieurs tables passe par `Database::transaction()`.
- **Formulaires** : une classe `…Form` a une méthode `handle(Request $request): FormResult`. `FormResult` porte `isValid()`, `data()` (le DTO), `errors()` et `old()`.
- **Migrations** : `migrations/0001_nom.php` rend la liste des instructions SQL. Le numéro est noté dans la table `schema_migration`. Une migration fusionnée ne change plus.

### Gabarits

Un gabarit est un fichier `.html.php`. Il ne contient que des conditions, des boucles et des appels à `$v`.

| Appel | Effet |
|---|---|
| `$v->e($valeur)` | Texte échappé |
| `$v->attr($valeur)` | Valeur d’attribut échappée |
| `$v->layout('site/layout', [...])` | Gabarit parent |
| `$v->start('nom')`, `$v->stop()`, `$v->block('nom')` | Zone remplie par la page |
| `$v->partial('site/components/faq', [...])` | Morceau de page, avec ses seules variables |
| `$v->path('blog_show', ['slug' => $slug])` | Adresse d’une route |
| `$v->asset('styles/base.css')` | Adresse d’un fichier de `public/assets/` |
| `$v->csrf('formulaire')` | Champ caché du jeton |
| `$v->nonce()` | Jeton CSP d’un script |

**Règle de sécurité :** PHP n’échappe rien tout seul. Chaque `<?=` est donc suivi de `$v->`, sans exception. `echo`, `print` et l’affichage direct d’une variable sont interdits. Le prompt 30 contrôle cette règle automatiquement.

### Fichiers CSS et JavaScript

Les feuilles de style sont chargées par `<link>`, les scripts par `<script type="module">`. En production, `$v->asset()` donne `/assets/v<version>/…` ; `.htaccess` retire ce segment. Les `import` relatifs et les polices suivent ainsi la version, et le cache peut durer un an. En local, le segment est absent.

## Contrats entre modules

Ces signatures sont fixées. Les prompts s’appuient dessus. L’agent ne les change pas sans accord.

```php
namespace App\Content\Contract;
interface ContentReaderInterface {
    public function text(string $key, ?string $locale = null): string;
    public function html(string $key, ?string $locale = null): string;     // HTML déjà nettoyé
    /** @return list<array<string, mixed>> */
    public function items(string $key, ?string $locale = null): array;
    public function flag(string $key): bool;
    /** @return array<string, mixed> */
    public function section(string $page, string $section, ?string $locale = null): array;
}

namespace App\Catalog\Contract;
interface PriceProviderInterface {
    public function planPrice(string $serviceCode, string $planCode): int; // euros HT
    public function startingPrice(string $serviceCode): int;
}

namespace App\Lead\Contract;
interface LeadRecorderInterface {
    public function record(LeadInput $input): LeadReceipt;                 // enregistre, puis envoie l’e-mail
}

namespace App\Activity\Contract;
interface ActivityLoggerInterface {
    /** @param array<string, scalar|null> $context jamais de donnée personnelle */
    public function log(string $action, string $target, array $context = []): void;
}

namespace App\Shared\Security;
interface HumanVerifierInterface { public function verify(\App\Core\Http\Request $request): bool; }

namespace App\Seo\Contract;
interface SitemapProviderInterface { /** @return iterable<SitemapEntry> */ public function entries(): iterable; }
// PageSchemasInterface et ContentSchemasInterface : données structurées, une méthode par type schema.org.

namespace App\SiteAudit\Contract;
interface AuditCheckInterface {
    public function code(): string;
    public function pillar(): AuditPillar;
    public function maxPoints(): int;
    public function evaluate(PageSnapshot $page): CheckResult;
}
// PageSnapshot : url, statusCode, headers, html, size, responseTime, redirects,
// ?PageDocument $document = null, bool $hasSitemap = false, bool $httpRedirectsToHttps = false.

namespace App\Chatbot\Contract;
interface ChatbotInterface {
    public function isEnabled(): bool;
    public function reply(ChatMessage $message): ChatReply;
}
```

### Fonctions de vue du site

Toujours appelées par `$v`, par exemple `$v->txt(…)`.

| Fonction | Effet |
|---|---|
| `txt('accueil.ouverture.titre')` | Texte échappé, espaces insécables françaises ajoutées |
| `txt_html('…')` | Texte riche nettoyé |
| `txt_items('…')` | Liste d’éléments |
| `txt_json('page', 'section')` | Textes d’un bloc interactif, pour son module JavaScript |
| `site_image('…', ['sizes' => '…', 'eager' => false])` | Balise `<img>` complète : `srcset`, `width`, `height`, `alt`, chargement différé |
| `plan_price('web', 'essentiel')`, `starting_price('web')` | Prix mis en forme |
| `setting('contact.phone')` | Coordonnées et réglages |

## Données

Clé primaire entière automatique, `created_at` et `updated_at` partout, jeu de caractères `utf8mb4`.

| Table | Champs principaux | Remplace |
|---|---|---|
| `content_value` | `content_key`, `locale`, `value` JSON, `updated_by` ; unique (`content_key`, `locale`) | `site_texts`, textes en dur |
| `setting` | `setting_key` unique, `value` JSON | `cms_records` |
| `locale` | `code`, `label`, `is_default`, `is_active`, `is_indexable`, `position` | `site_languages` |
| `media` | `path`, `mime`, `width`, `height`, `size`, `sha256`, `created_by` | `media` |
| `media_translation` | `media_id`, `locale`, `alt` | nouveau |
| `account` | `email`, `display_name`, `password`, `role`, `totp_secret` chiffré, `is_active`, `last_login_at` | `admin_users` |
| `activity_log` | `account_id`, `action`, `target`, `context` JSON, `created_at` | `audit_logs` |
| `service` | `code`, `slug`, `position` | `catalog.php` |
| `service_plan` | `service_id`, `code`, `price`, `is_monthly`, `is_highlighted`, `position` | `tarifs` |
| `service_plan_translation` | `plan_id`, `locale`, `name`, `tagline`, `delay`, `features` JSON | nouveau |
| `lead` | `reference`, `source`, `service_code`, `name`, `email`, `phone`, `company`, `message`, `details` JSON, `status`, `internal_notes`, `mail_sent`, `consent_at` | `contact_requests` |
| `project`, `project_translation` | voir prompts 04 et 18 | JSON |
| `article`, `article_translation`, `article_revision` | voir prompts 04 et 20 | JSON, `site_article_translations` |
| `job_offer`, `job_offer_translation` | champs de `career_offers` | `career_offers` |
| `job_application` | champs de `career_applications` | `career_applications` |
| `team_member`, `team_member_translation` | nom, rôle, photo, présentation, `slug`, position | JSON |
| `client_logo` | nom, lien, `media_id`, position, visible | JSON |
| `newsletter_subscriber` | `email`, `token_hash`, `status`, `source`, `consent_at`, dates | `newsletter_subscribers` |
| `custom_page`, `custom_page_translation` | `slug`, statut, titre, résumé, contenu | JSON |
| `redirect` | `from_path` unique, `to_path` | nouveau |
| `rate_limit_hit` | `limiter`, `key_hash`, `created_at` | fichiers de limites |
| `schema_migration` | `version`, `applied_at` | nouveau |

### SQL commun à MySQL et MariaDB

- Tables `InnoDB`, `utf8mb4`, collation `utf8mb4_unicode_ci`. Jamais `utf8mb4_0900_ai_ci`, propre à MySQL.
- Colonnes `JSON` lues et écrites en entier par PHP. Jamais les opérateurs `->` et `->>`, ni un tri ou un filtre SQL dans du JSON.
- Aucun index sur une expression, aucune table JSON indexée, aucune fonction propre à un seul des deux.
- Pour écrire ou mettre à jour : `ON DUPLICATE KEY UPDATE colonne = VALUES(colonne)`.

## Sécurité

| Menace | Réponse |
|---|---|
| Vol de compte | Mot de passe haché par `password_hash`, remis à niveau par `password_needs_rehash`, 12 caractères au moins, 5 échecs par adresse IP et 10 par compte en 15 minutes, double authentification, session renouvelée à la connexion |
| Accès non autorisé | `AccountRole::Editor` pour les contenus, `AccountRole::Admin` pour les réglages et les comptes ; contrôle sur chaque route |
| Injection SQL | PDO, requêtes préparées réelles (`ATTR_EMULATE_PREPARES` à `false`), aucune variable dans le SQL. Une colonne de tri vient d’une liste fermée |
| Script injecté (XSS) | Règle `<?= $v->`, nettoyage par liste blanche, CSP à jeton unique |
| Requête forgée (CSRF) | Jeton sur tous les formulaires et tous les envois JSON |
| Robots | Champ piège, Turnstile, limitation par session et par adresse IP |
| Fichier piégé | Type réel vérifié, nom généré, stockage dans `var/`, image réécrite par GD |
| Accès au réseau interne (SSRF) | Audit : adresse publique vérifiée puis figée à chaque redirection |
| Fuite de secrets | `.env.local` hors Git, variables d’environnement en production, journaux sans donnée personnelle |

En-têtes repris de `reference/site-actuel/config/security.php`, avec un durcissement : `style-src 'self'`. Les styles en ligne des maquettes deviennent donc des classes.

## Langues, référencement et accessibilité

- Une seule adresse par page. `?lang=` choisit la langue. L’adresse canonique suit la règle actuelle.
- `hreflang` et plan du site : uniquement pour les langues marquées « Dans Google ».
- Repli : langue demandée, puis français, puis valeur du schéma.
- Données structurées : `Organization`, `BreadcrumbList`, `Service`, `Article`, `JobPosting`, `FAQPage`, seulement avec des données réelles.
- Le contenu est rendu par le serveur. Sans JavaScript, tout le texte se lit et les formulaires classiques s’envoient.
- `prefers-reduced-motion` et bouton « Mettre en pause » respectés comme dans les maquettes.

## Chatbot IA : place réservée

Le chatbot arrivera après le développement. Seul le minimum est posé en phase 00 :

- `App\Chatbot\Contract\ChatbotInterface`, avec `DisabledChatbot` comme seule implémentation ;
- adresses `/chatbot-ask` et `/chatbot-lead` déclarées, réponse 404 tant qu’il est désactivé ;
- source de demande `chatbot` dans l’énumération `LeadSource` ;
- emplacement vide `$v->block('chatbot')` avant la fin du layout.

Aucune table, aucun écran, aucun appel à une IA avant le prompt 32.

## Mise en ligne

Hébergement mutualisé IONOS, comme aujourd’hui : préparation par GitHub Actions (`composer install --no-dev`, numéro de version des fichiers), envoi par SFTP, migrations lancées par SSH (`php bin/console migrate`). Le domaine pointe sur `public/`. Le détail est dans le prompt 31.
