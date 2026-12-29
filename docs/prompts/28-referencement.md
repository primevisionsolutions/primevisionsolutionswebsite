# Prompt 28. Référencement et redirections

## Objectif

Garder le référencement acquis et compléter les parties techniques.

## À lire

`reference/site-actuel/pages/sitemap.php`, `src/Core/Router.php`, `public/robots.txt`, `public/site.webmanifest`, `config/sitemap-dates.php`, `docs/AUDIT-SEO-SECURITE-2026-11.md`, et la liste d’adresses de `docs/01-ANALYSE-TECHNIQUE.md`.

## Règles

- Plan du site : pages publiées et proposées à Google. `lastmod` réel. `hreflang` seulement si plusieurs langues sont proposées à Google. Jamais une redirection, un brouillon ou une page en `noindex`.
- Redirections 301 de `01-ANALYSE-TECHNIQUE.md`, puis table `redirect`. Une seule redirection par trajet, aucune boucle, destination interne uniquement.
- `/index.php` redirige vers `/`, la barre finale est retirée, les paramètres sont gardés.
- Un aperçu (`?preview=`) est toujours en `noindex` et réservé aux comptes connectés.
- Données structurées : réelles uniquement. Aucune note, aucun avis. `JobPosting` : pas de salaire si la valeur est « Selon l’expérience ».
- Image de partage : celle du contenu. Une image de partage par défaut n’existe pas dans les sources : demande.
- `security.txt` : reprendre le contact actuel. La date d’expiration est à confirmer.

## Fichiers, dans l’ordre

1. `src/Seo/Service/CanonicalUrl.php`, `HreflangBuilder.php`
2. `src/Seo/StructuredData/` : une classe par type.
3. `src/Seo/View/SeoHelper.php`, `templates/site/partials/seo.html.php`
4. `src/*/Service/*SitemapProvider.php`, un par module qui a des pages
5. `src/Seo/Controller/Site/SitemapController.php`, `RobotsController.php`, `SecurityTxtController.php`
6. `src/Seo/Middleware/RedirectMiddleware.php`
7. `public/site.webmanifest`, icônes : `design-elements/logo/`. Si une taille manque, demande.
8. Remplacement, dans les pages déjà faites, des balises provisoires par le composant commun.

## Commit

`feat(seo): ajoute le plan du site, les redirections et les données structurées`

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, écran, champ ou effet absent des sources citées.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais le commit, rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
