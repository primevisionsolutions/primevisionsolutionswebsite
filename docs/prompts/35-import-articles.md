# Prompt 35. Reprendre les articles en ligne de la production

À faire **après** la fusion du prompt 34 dans `develop`. Branche : `feature/35-import-articles`, depuis `develop` à jour.

Règles d’`AGENTS.md` inchangées. Tu t’arrêtes au moindre doute.

## But

Le blog local doit contenir les articles **réellement en ligne** sur https://primevisionsolutions.fr, avec leur texte, leurs dates et leurs liens « À lire aussi ». Ce prompt est une exception à la règle « tout le contenu est à refaire » : le client demande de reprendre ces textes.

## Sources, en lecture seule

1. La base de production : `C:\Users\hamdi\Desktop\db5021729016_hosting-data_io.sql`.
2. L’ancien code : `reference/site-actuel/`.

Le dump contient des comptes, des empreintes de mots de passe, des e-mails et des candidatures. **Ne le copie pas dans le dépôt, ne l’importe pas dans la base du nouveau site, ne recopie aucune de ces données.** Lis seulement ce qui concerne les articles.

## Les dix articles à reprendre

| Slug | Source du texte français |
|---|---|
| `prix-site-internet-tpe-pme` | base, `cms_records`, clé `article:<slug>` |
| `agence-web-paris-choisir-son-agence` | base |
| `chatbot-ia-automatisation-pme` | base |
| `creer-boutique-en-ligne-etapes-budget` | base |
| `application-sur-mesure-entreprise` | base |
| `design-ui-ux-site-application` | base |
| `maintenance-site-web-pourquoi-combien` | base |
| `application-mobile-pme-cout-etapes` | `content/articles/<slug>.php` (absent de la base) |
| `audit-seo-performance-site-web-guide` | `content/articles/<slug>.php` |
| `tableaux-de-bord-bi-pme-piloter-activite` | `content/articles/<slug>.php` |

- **La base l’emporte toujours sur le fichier** (texte et date).
- Ne reprends pas les slugs masqués (`cms_records`, clé `hidden`) : leurs redirections existent déjà.
- `article_rev:*` est un historique : ignore-le.
- Avant de commencer, refais cet inventaire. S’il diffère du tableau, arrête-toi.
- Les trois fichiers PHP construisent leur texte avec `euro($tarifs…)` et `$slugs` : exécute-les hors du site pour obtenir le HTML, avec les tarifs de production (`legacy:catalog.json`, à vérifier contre l’ancien code).

## Traductions

Reprends aussi l’anglais et l’italien : `content/articles-en/`, `content/articles-it/` et la table `site_article_translations` (`entity_type = 'article'`). Quand une langue existe dans la base et dans un fichier, la base l’emporte. Une traduction absente reste absente : n’en écris aucune.

## Correspondance des champs

| Production | Nouveau site |
|---|---|
| `slug` | `article.slug`, inchangé |
| `h1` | `article_translation.title` |
| `title` | `seo_title` |
| `desc` | `summary` |
| `body` (HTML) | `body_json` |
| `date` | `published_at`, à 12:00 heure de Paris, en UTC ; statut publié ; `ever_published = 1` |
| `cat` | `topic` (`ArticleTopic`) ; le référencement va dans `seo`, sans service |
| `service`, ou `seo_links.service_articles` | `service_code` |
| `seo_links.article_related` (et à défaut `src/Cms/internal-links.php`) | `related_article_ids`, 3 au plus, sans les slugs masqués |

`short`, `keywords`, `imgAlt`, `updated` et `author` ne sont pas repris. La durée de lecture est calculée par `ReadingTime`.

## Conversion du corps

- Passe par `ArticleBlockCodec` et `ArticleBlockFactory` : aucun HTML brut enregistré.
- **Les tableaux doivent devenir des blocs `table`.** `RichTextSplitter` les aplatit en paragraphes : construis-les avec la fabrique. Un titre `<caption>` devient le paragraphe qui précède le tableau.
- `<ol>` devient une liste à puces (`ListBlock`). Si la numérotation porte le sens, signale-le.
- Retire le bloc `div.post-cta` et ses boutons : le modèle d’article a déjà sa carte de fin et son formulaire.
- `p.lead-p` devient un paragraphe ordinaire, en première position.
- Une question-réponse devient un bloc `faq`.
- Pour chaque article, compare le texte brut avant et après (hors `post-cta`) : aucune phrase ne doit manquer.

## Prix et règles de contenu

- Aucun prix de **notre catalogue** écrit en chiffres : remplace-le par le repère `[prix:…]` correspondant.
- Les fourchettes « du marché » (exemple : « entre 1 500 € et 4 000 € »), et tout montant qui ne correspond plus à nos formules, ne se devinent pas : **liste-les avec leur phrase et demande** avant d’enregistrer.
- Même chose pour toute mention de « commission » sur notre offre, toute promesse ou offre qui n’existe plus, et tout lien vers une page absente du nouveau site.

## Images

Les images de production sont des illustrations SVG génériques (`svc-*`, `tarifs`) : **ne les reprends pas**. `maintenance-site-web-pourquoi-combien` garde sa couverture actuelle ; les neuf autres restent sans image (filigrane prévu par le modèle).

## Comment faire

1. Écris le contenu extrait dans `data/articles-prod/<slug>.json` (texte des articles uniquement, versionné), pour rejouer l’import à la mise en ligne sans le dump.
2. Crée la commande `app:import:articles`, dans `src/Blog/Command/`, qui lit ces fichiers et passe par les repositories du blog, en transaction.
3. Les dix slugs existent peut-être déjà (`app:seed:articles`, trois publiés avec le texte des maquettes, sept brouillons vides) : la commande **les met à jour** avec le texte de production.
4. Elle ne doit jamais écraser un article modifié depuis le dashboard (une ligne dans `article_revision`) : elle le signale et passe au suivant.
5. Relancée deux fois, elle ne change rien et ne crée aucun doublon.
6. Sauvegarde les tables `article`, `article_translation` et `article_revision` locales avant le premier lancement, hors du dépôt.
7. Ajoute la commande à `docs/MISE-EN-LIGNE.md`, après `app:seed:articles`.

## Vérifications à rapporter

- `/blog` affiche les dix articles, dans l’ordre des dates de production.
- Chaque `/blog/{slug}` répond 200 en français, puis en anglais et en italien s’ils sont servis.
- Les tableaux, listes, sommaires et « À lire aussi » s’affichent.
- Aucun `[prix:` visible, aucun bouton « Demander un devis » resté dans le corps.
- Le second lancement de la commande n’annonce aucun changement.

Termine par un rapport honnête, article par article : repris, ignoré, en attente d’une réponse.

## Commit

`feat(blog): reprend les articles en ligne de la production`
