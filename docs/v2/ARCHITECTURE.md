# Version 2 — Architecture et guide de contribution

## Principes

1. **Mêmes fonctionnalités, même design.** Seuls la structure et le code changent.
   Chaque modification est validée par le **filet de non-régression** : 185 cas HTTP (pages FR/EN/IT,
   redirections, erreurs, formulaires, parcours complets) doivent produire exactement le même résultat
   que la version 1, avec et sans base de données.
2. **Migration progressive (« strangler fig »).** Le noyau de la v2 reçoit toutes les requêtes ;
   une page non encore migrée est servie par son script historique. Le site n'est jamais cassé.
3. **SOLID et injection de dépendances.** Une classe = une responsabilité ; les dépendances
   (base, e-mail, session, horloge…) sont des interfaces fournies par le conteneur, remplaçables dans les tests.
4. **Aucune dépendance d'exécution.** Composer ne sert qu'aux outils de développement ;
   l'hébergement n'a pas besoin de `vendor/` (chargeur PSR-4 de repli dans `src/bootstrap.php`).

## Structure

```
config/
  routes.php          chemins statiques → nom de page
  controllers.php     pages migrées → service contrôleur (v2)
  services.php        déclaration des services (injection de dépendances)
src/
  App/                CODE VERSION 2 (namespace App\, PSR-4, PHPStan niveau 8)
    Kernel.php        noyau HTTP : méthode → route → contrôleur v2 ou page historique
    Application.php   assemblage conteneur + noyau
    Container/        conteneur d'injection de dépendances
    Http/             Request, Response, Router, RouteMatch, LegacyPage, Controller, Session/
    Infrastructure/   Database/SchemaGuard, Mail/ (Mailer, NativeMailer…), Security/RateLimiter
    Leads/            formulaires de lead : LeadController (pipeline commun) + Form/ (un par formulaire)
    Support/          Lang, Text, Clock
  Core/ Cms/ Support/ Admin/   CODE HISTORIQUE (migré module par module)
pages/ templates/     pages et gabarits historiques (vues)
public/               racine web : index.php (contrôleur frontal), assets, admin
tests/
  Unit/               tests PHPUnit de la v2
  Snapshot/           filet de non-régression (cases.json + références v1)
```

## Cycle d'une requête

```
public/index.php → src/bootstrap.php → Application::kernel() → Kernel::handle(Request)
   ├─ méthode non autorisée → 405
   ├─ Router::match() → redirection 301
   ├─ page présente dans config/controllers.php → contrôleur v2 → Response::send()
   └─ sinon → LegacyPage : cache HTTP, puis pages/<page>.php (portée globale)
```

## Ajouter ou migrer une page

1. Écrire le contrôleur dans `src/App/<Module>/` (implémente `App\Http\Controller\Controller`).
2. Le déclarer dans `config/services.php`, puis associer la page dans `config/controllers.php`.
3. Supprimer le script `pages/<page>.php` devenu inutile.
4. Lancer `composer check` (style, PHPStan, PHPUnit, non-régression) : tout doit être vert.

Exemple réel : les 4 formulaires de lead (`App\Leads`). Les étapes communes (méthode, jeton CSRF,
champ piège, limitation) sont dans `LeadController` ; chaque formulaire ne décrit que ses règles
(`LeadPolicy`) et son traitement (`LeadForm::handle`). Ajouter un formulaire = une classe de plus.

## Commandes

| Commande | Rôle |
|---|---|
| `composer install` | outils de développement (PHPUnit, PHPStan, PHP-CS-Fixer) |
| `composer test` | tests unitaires |
| `composer stan` | analyse statique (niveau 8) |
| `composer cs` / `composer cs:fix` | contrôle / correction du style (PER-CS 2.0) |
| `tests/Snapshot/run.sh verify` | non-régression sans base de données |
| `SNAP_DB=sqlite tests/Snapshot/run.sh verify` | non-régression avec base SQLite |
| `composer check` | tout à la fois (exécuté aussi par la CI sur chaque push hors `main`) |

Les références du filet ne doivent être réenregistrées **que depuis la version 1** (`run.sh record`
sur une copie de `main`) : elles décrivent le comportement à conserver.

## Avancement de la migration

| Module | État |
|---|---|
| Noyau HTTP (Kernel, routeur, requête/réponse, conteneur) | ✅ v2 |
| Vérification des tables (plus de CREATE/ALTER à chaque requête) | ✅ v2 (SchemaGuard) |
| Lectures CMS mémorisées par requête | ✅ |
| Envoi d'e-mails (Mailer) | ✅ v2 (utilisé par les leads) |
| Formulaires de lead : chatbot, simulateur, ateliers, audit | ✅ v2 (App\Leads) |
| Formulaire de devis /contact, newsletter | ⏳ à migrer (réutilisera Leads + Mailer) |
| Chatbot (questions), audit (analyse, PDF), simulateur (PDF) | ⏳ |
| Carrières (offres, candidatures, CV) | ⏳ |
| Pages de contenu (accueil, services, blog, réalisations…) et gabarits | ⏳ |
| Traductions (146 `match(lang)` vers `t()`) | ⏳ |
| Administration (/admin) | ⏳ |
