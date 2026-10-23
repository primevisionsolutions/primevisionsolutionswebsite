# Arborescence cible

```
.htaccess                       (repli si le domaine ne pointe pas sur /public)
.gitignore
.github/workflows/deploy.yml
migrate.php                     (à lancer une fois puis à supprimer)
config/    app.php (privé) · app.example.php · site.php · catalog.php · routes.php · security.php
src/       bootstrap.php · Core/ (Router, Security, Database, session, base) · Support/helpers.php · Cms/ (cms, blog-data) · Admin/lib.php
pages/     index about services tarifs contact blog mentions-legales confidentialite 404 service article page chatbot-lead sitemap
templates/ header footer cookies chat chatbot-widget
content/   articles/*.php · services-content.php
storage/   data/ (JSON CMS) · logs/ · cache/ · sessions/        (hors web)
database/  pvs_site.sql · catalog-initial.json
scripts/   check-db.php · import-json.php
docs/      README.md · MIGRATION-IONOS.md · SEO-DEPLOIEMENT.md
public/    ← racine web du domaine
  index.php · .htaccess · robots.txt · favicon.ico · site.webmanifest
  assets/ (css, js, img)  ·  admin/ (écrans du tableau de bord)
```

# Contenu du zip (fichiers nouveaux ou modifiés)
public/index.php, public/.htaccess, public/assets/img/.htaccess, .htaccess, .gitignore, .github/workflows/deploy.yml,
config/{routes,site,catalog,security}.php, src/bootstrap.php, src/Core/{Router,Security,base,session}.php,
src/Support/helpers.php, pages/sitemap.php, storage/*/.gitkeep, migrate.php

# Fichiers déplacés/adaptés par migrate.php
Tout le reste (pages, templates, articles, admin, assets, data, Database.php, cms.php, blog-data.php, scripts) est déplacé
et ses chemins sont corrigés automatiquement.
