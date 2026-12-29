# Prompt 00. Socle : installation et architecture

## Objectif

Écrire le noyau en PHP natif, poser l’arborescence, les réglages et les contrats entre modules. Aucune page visible, aucun design.

## À lire

`AGENTS.md`, tous les documents `docs/0*.md`, puis :

- `reference/site-actuel/config/security.php` : en-têtes et CSP actuels ;
- `reference/site-actuel/public/.htaccess` : règles Apache ;
- `reference/site-actuel/src/Core/`, pour les règles seulement ;
- documentation officielle de PHP 8.5 et des trois bibliothèques.

## Préalables

- PHP : `C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe`. Il n’a pas de `php.ini`. **Demande au client** de copier `php.ini-development` en `php.ini` et d’activer `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium`, `zip`. Ne modifie pas Laragon toi-même.
- Base locale : demande le nom de la base, l’utilisateur et le port. Le client écrit les secrets dans `.env.local`.
- Le dossier contient déjà `docs/`, `reference/`, `design-elements/`, `images-ia/`, `AGENTS.md`, `CLAUDE.md` et `.gitignore`. Aucun ne doit être écrasé.

## Étapes, dans l’ordre

### A. Dépôt

1. `git init -b main`.
2. Premier commit, avec `AGENTS.md`, `CLAUDE.md`, `.gitignore`, `docs/`, `design-elements/` : `chore: ajoute le cadrage du projet`.
3. Branches `develop`, puis `feature/00-socle`.

### B. Installation

4. `composer.json` : `"php": "^8.5"`, PSR-4 `App\\` vers `src/`, `App\\Tests\\` vers `tests/`, `minimum-stability: stable`.
5. `composer require` de `phpmailer/phpmailer`, `dompdf/dompdf`, `endroid/qr-code`. Rien d’autre. Une incompatibilité avec PHP 8.5 est une question, jamais un `--ignore-platform-reqs`.
6. Dossiers de `02-ARCHITECTURE.md`. `.gitkeep` dans `public/media/`.

### C. Noyau, fichier par fichier

Signatures : section « Le noyau » de `02-ARCHITECTURE.md`.

7. `.env` : noms des variables, valeurs vides ou sans danger. `APP_ENV`, `APP_URL`, `APP_SECRET`, `APP_RELEASE`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, `MAILER_FROM`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET`, `AUDIT_SIGNING_KEY`, `TOTP_ENCRYPTION_KEY`.
8. `src/Core/Config/EnvLoader.php` : lit `.env` puis `.env.local` ; une variable du serveur gagne toujours. `src/Core/Config/Config.php` : `string()`, `int()`, `bool()`. Une variable obligatoire absente arrête le site avec un message dans le journal.
9. `config/app.php`, `config/modules.php`, `config/security.php`, `config/rate_limits.php` (valeurs de `05-REGLES-METIER.md`, session et IP séparées).
10. `src/Core/Container.php`, `ModuleInterface.php`
11. `src/Core/Http/Request.php`, `UploadedFile.php`, `Response.php`, `JsonResponse.php`, `RedirectResponse.php`, `FileResponse.php`, `Cookie.php`. L’adresse du visiteur est `REMOTE_ADDR` ; les en-têtes `X-Forwarded-*` sont ignorés.
12. `src/Core/Http/HttpException.php` : code et message interne.
13. `src/Core/Security/AccountRole.php` : `Editor`, `Admin`, méthode `includes(self $other): bool`.
14. `src/Core/Routing/Route.php`, `RouteCollector.php`, `Router.php`, `UrlGenerator.php`
15. `src/Core/Http/MiddlewareInterface.php`, `MiddlewarePipeline.php`
16. `src/Core/Database/Database.php` : PDO, `utf8mb4`, exceptions, requêtes préparées réelles ; `fetchOne`, `fetchAll`, `execute`, `lastInsertId`, `transaction(\Closure $work): mixed`.
17. `src/Core/Database/Migrator.php`, `src/Core/Database/MigrateCommand.php`
18. `src/Core/Session/Session.php` : cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, mode strict, fichiers dans `var/sessions`, messages affichés une seule fois. `src/Core/Session/SessionMiddleware.php`.
19. `src/Core/Security/CsrfTokens.php` : un jeton par formulaire, comparé par `hash_equals`. `CsrfMiddleware.php` : contrôle tout envoi autre que GET, HEAD et OPTIONS, dans le champ `_token` ou l’en-tête `X-CSRF-Token`.
20. `src/Core/Security/SecurityHeadersMiddleware.php` : en-têtes du site actuel. CSP avec jeton pour les scripts, `style-src 'self'`, Turnstile dans `script-src`, `connect-src` et `frame-src`, `frame-ancestors 'none'`.
21. `src/Core/Security/RateLimiter.php` : `consume(string $limiter, string $keyHash): bool`. Fenêtre glissante dans `rate_limit_hit`. L’essai est inscrit puis compté ; un essai refusé est retiré. Une fois sur cent, les lignes périmées sont supprimées.
22. `src/Core/Security/HtmlSanitizer.php` : analyse par `Dom\HTMLDocument`, puis **reconstruction** avec les seules balises `p`, `h2`, `h3`, `ul`, `ol`, `li`, `strong`, `em`, `a`, `br`, `blockquote`, `table`, `thead`, `tbody`, `tr`, `th`, `td`. Seul attribut : `href`, en `https`, `mailto`, `tel` ou chemin interne. `script` et `style` disparaissent avec leur contenu ; les autres balises inconnues laissent leur texte.
23. `src/Core/Validation/Validator.php` : obligatoire, longueur, e-mail, téléphone, adresse web, entier borné, valeur d’énumération. `src/Core/Form/FormInterface.php`, `FormResult.php`.
24. `src/Core/View/ViewHelperInterface.php`, `View.php`, `ViewFactory.php`. Une fonction inconnue lève une exception.
25. `src/Core/Log/Logger.php` : un fichier par jour dans `var/log`, 14 jours gardés, aucune donnée personnelle.
26. `src/Core/Cache/FileCache.php` : durée limitée, écriture dans un fichier temporaire puis renommage, contenu JSON. Jamais `unserialize`.
27. `src/Core/Mail/Mail.php`, `MailerInterface.php`, `SmtpMailer.php` : PHPMailer, texte et HTML. Un échec est journalisé et rendu à l’appelant.
28. `src/Core/Http/SafeHttpClient.php` : cURL pour les services connus (Turnstile), délais courts, certificat vérifié, aucune redirection.
29. `src/Core/Error/ErrorMiddleware.php` : détail en local seulement. En production : journal, puis page 404 ou 500. Ces pages attendent leur maquette (B2) : réponse en texte simple d’ici là.
30. `src/Core/Console/CommandInterface.php`, `ConsoleOutput.php`, `ConsoleApplication.php`
31. `src/Core/Kernel.php`, puis `public/index.php` et `bin/console`, réduits au démarrage.
32. `public/.htaccess` : contrôleur frontal, redirections `http` et `www`, fichiers cachés bloqués, segment `/assets/v…/` retiré, cache d’un an pour `/assets/v…/`, exécution de PHP interdite dans `media/`.
33. `migrations/0001_noyau.php` : `rate_limit_hit`. La table `schema_migration` est créée par `Migrator`.

### D. Classes communes

34. `src/Shared/Security/HumanVerifierInterface.php`, puis `TurnstileVerifier.php`. Sans clé et hors production, il accepte. Sans clé en production, il **refuse** et journalise.
35. `src/Shared/Security/Honeypot.php`
36. `src/Shared/Security/ClientKey.php` : clé de limitation dérivée de l’IP par HMAC. L’IP n’est jamais enregistrée en clair.
37. `src/Shared/Http/JsonResult.php` : format `{ok, message, field?, ref?}`.
38. `src/Shared/Reference/ReferenceGenerator.php` : `generate(string $prefix, DateTimeImmutable $now): string`.
39. `src/Shared/Text/Slugger.php`, `src/Shared/Text/FrenchTypography.php` : espace insécable avant `? ! : ; » €` et après `«`.
40. `src/Shared/SharedModule.php`

### E. Contrats

41. Toutes les interfaces de la section « Contrats entre modules » de `02-ARCHITECTURE.md`, avec les classes qu’elles citent. Champs :
    - `LeadInput` : `source`, `name`, `email`, `phone`, `company`, `message`, `serviceCode`, `details`, `consentAt`, `locale` ;
    - `LeadReceipt` : `reference`, `mailSent` ;
    - `LeadSource` : `contact`, `page`, `estimate`, `audit`, `style_config`, `mobile_sim`, `demo_ia`, `chatbot` ;
    - `SitemapEntry` : `routeName`, `routeParams`, `lastModified` ;
    - `AuditPillar` : `speed`, `google`, `security`, `phone`, `contact` ;
    - `CheckResult` : `points`, `valueKey`, `valueParams` ;
    - `PageSnapshot` : `url`, `statusCode`, `headers`, `html`, `size`, `responseTime`, `redirects` ;
    - `ChatMessage` : `text`, `conversationId` ; `ChatReply` : `text`.
42. `src/Chatbot/ChatbotModule.php`, `src/Chatbot/Service/DisabledChatbot.php`, `src/Chatbot/Controller/Site/ChatbotController.php` : 404 tant que le chatbot est désactivé.

### F. Documentation

43. `README.md` : présentation, installation locale, commandes, liens vers `docs/`.
44. `docs/CORRESPONDANCE-CLASSES.md` : tableau vide « maquette, site, rôle ».

## Commits

1. `chore: ajoute le cadrage du projet`
2. `feat(socle): écrit le noyau en PHP natif`
3. `feat(socle): ajoute les classes communes et les contrats entre modules`

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, écran, champ ou effet absent des sources citées.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais le commit, rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
