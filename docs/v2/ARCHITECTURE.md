# Version 2 — Architecture et guide de contribution

## Principes

1. **Mêmes fonctionnalités, même design.** Seuls la structure et le code changent.
   Chaque modification est validée par le **filet de non-régression** : 232 cas HTTP (pages FR/EN/IT,
   redirections, erreurs, aperçus, filtres, formulaires et parcours complets) doivent produire exactement le
   même résultat que la version 1, sans base, avec SQLite et avec MySQL (administration connectée comprise).
2. **Un seul point d'entrée par espace.** Site public : `public/index.php` → noyau v2. Administration :
   `public/admin/<écran>.php` ne contient que le nom de l'écran et inclut `src/Admin/front.php`.
   Aucun code applicatif dans la racine web.
3. **Contrôleurs minces, vues sans logique.** Le contrôleur lit la requête, appelle les services et transmet
   des variables à la vue ; la vue (`resources/views/`) ne fait que de l'affichage (plus de `$_POST`,
   `$_SESSION`, `header()`, `exit` ni de 404 dans les vues).
4. **SOLID et injection de dépendances.** Une classe = une responsabilité ; les dépendances
   (base, e-mail, session, horloge, limiteur…) sont des interfaces fournies par le conteneur, remplaçables dans les tests.
5. **Aucune dépendance d'exécution.** Composer ne sert qu'aux outils de développement ;
   l'hébergement n'a pas besoin de `vendor/` (chargeur PSR-4 de repli dans `src/bootstrap.php`).

## Structure

```
config/
  routes.php            chemins statiques → nom de page
  controllers.php       pages ayant un contrôleur dédié → service du conteneur
  services.php          déclaration des services (injection de dépendances)
src/
  App/                  CODE VERSION 2 (namespace App\, PSR-4, PHPStan niveau 8, PER-CS)
    Kernel.php          noyau HTTP : méthode → route → contrôleur (dédié ou PageController)
    Http/               Request, Response, Router, Cache/PageCache, Session/, PayloadReader, FileResponse
    View/               ViewRenderer (portée isolée), PageResponder (rendu + cache)
    Infrastructure/     Database/SchemaGuard, Mail/, Security/ (RateLimiter, CsrfTokens, HumanVerification)
    Leads/              4 formulaires de lead JSON (pipeline commun LeadController)
    Contact/            demande de devis /contact
    Careers/            liste des offres, fiche offre et candidature (CV)
    Content/            articles, pages libres, équipe, réalisations, fiches services (+ aperçus)
    Newsletter/ Chatbot/ Audit/ Simulator/   endpoints JSON et PDF
    Seo/                sitemap XML
    Admin/              écrans autorisés, contrôle d'accès (AdminGuard), cookie de session
    Support/            Lang, Text, Clock, Translator, HtmlSanitizer
  Core/ Cms/ Support/   bibliothèques historiques (accès aux données), appelées via des adaptateurs v2
  Admin/                lib.php (gabarit et aides de l'administration), front.php (point d'entrée)
resources/
  views/pages/          vues des pages publiques
  views/partials/       gabarits (en-tête, pied de page, widgets)
  admin/                écrans de l'administration (hors racine web)
public/                 index.php, assets, admin/*.php (points d'entrée d'une ligne)
tests/Unit/             tests PHPUnit
tests/Snapshot/         filet de non-régression (cases.json + références v1)
```

## Cycle d'une requête publique

```
public/index.php → src/bootstrap.php → Application::kernel() → Kernel::handle(Request)
   ├─ méthode non autorisée → 405
   ├─ Router::match() → redirection 301, ou page + paramètres
   ├─ page déclarée dans config/controllers.php → contrôleur dédié (ex. ContactController)
   └─ sinon → PageController : réponse en cache, ou rendu de resources/views/pages/<page>.php
Réponse : PageCache décide (cache public 5 min + ETag/304, ou no-store) → Response::send()
```

## Ajouter une page ou un formulaire

1. Écrire le contrôleur dans `src/App/<Module>/` (implémente `App\Http\Controller\Controller`) ;
   pour afficher une page, utiliser `PageResponder::respond($request, $route, [variables])`.
2. Le déclarer dans `config/services.php`, puis associer la page dans `config/controllers.php`.
3. La vue `resources/views/pages/<page>.php` ne contient que l'affichage.
4. Lancer `composer check` : tout doit être vert.

## Commandes

| Commande | Rôle |
|---|---|
| `composer install` | outils de développement (PHPUnit, PHPStan, PHP-CS-Fixer) |
| `composer test` / `composer stan` / `composer cs` | tests unitaires / analyse statique / style |
| `tests/Snapshot/run.sh verify . 8400` | non-régression sans base de données |
| `SNAP_DB=sqlite tests/Snapshot/run.sh verify . 8401` | non-régression avec SQLite |
| `tests/Snapshot/rebaseline.sh` | régénère cas et références **depuis la version 1** |
| `composer check` | tout à la fois (exécuté aussi par la CI, avec la parité MySQL) |

## Avancement

| Module | État |
|---|---|
| Noyau HTTP, conteneur, routeur, cache de pages | ✅ v2 |
| Vues et gabarits (`resources/views`) sans logique HTTP | ✅ v2 |
| Formulaires : leads (4), devis /contact, newsletter, candidatures | ✅ v2 |
| Assistant, audit (analyse + PDF), devis PDF du simulateur | ✅ v2 |
| Pages de détail (articles, pages libres, équipe, réalisations, services), carrières, sitemap | ✅ v2 |
| Administration : point d'entrée unique, écrans hors racine web, contrôle d'accès, nettoyage HTML | ✅ v2 |
| Administration : traitement des formulaires de chaque écran | ⏳ scripts historiques (resources/admin) |
| Bibliothèques d'accès aux données (src/Cms, src/Core) | ⏳ appelées via adaptateurs v2 |
