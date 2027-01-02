# Prompt 20. Page Blog

Adresse : `/blog`. Branche : `feature/20-blog`.

## Objectif

Lister les articles avec recherche, sujet et tri.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/16-blog/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/blog.php`
2. `src/Blog/Dto/ArticleCard.php`, `src/Blog/Service/ArticleDirectory.php`
3. `src/Blog/Command/SeedArticlesCommand.php` : les dix articles de la maquette. Trois ont leur texte complet, dans `17-article-a`, `-b`, `-c`. **Les sept autres n’ont que titre, résumé, sujet et date** : crée-les en brouillon, n’écris pas leur contenu.
4. `src/Blog/Controller/Site/ArticleListController.php`
5. `templates/site/pages/blog/index.html.php`, `_latest`, `_filters`, `_card`
6. `public/assets/styles/pages/blog.css`
7. `public/assets/js/modules/article-filter.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. À lire avant de se lancer

- classes : `bl32`
- textes relevés : 12 (`textes.json`, entrée 0)
- images : `sv65.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`

### 2. Ce que coûte un site sans suivi

- classes : `li32`
- textes relevés : 75 (`textes.json`, entrée 1)
- images : `sv65.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `input` input → `x5qi` : «  »
  - `select` change → `x5ki` : «  »
  - `select` change → `x5si` : «  »
  - `button` click → `x5z` : « Tout afficher »
  - `button` click → `x5p` : « Voir les quatre autres articles »
  - `button` click → `fige` : « … »

### 3. Et votre site, où en est-il ?

- classes : `u16 u26`
- textes relevés : 6 (`textes.json`, entrée 2)

### 4. Parlons de votre projet.

- classes : `aucune` ; ancre `#devis`
- textes relevés : 10 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Dernier article** en tête. Sans filtre, il n’est pas répété dans la liste.
- **Grille** : cinq articles, puis « Voir les … autres articles ». Alternance de lignes de deux et de trois : calcul `la`, `p32`, `g32`.
- Constante `BG` pour le texte de recherche. Dates au format « 27 novembre 2026 ».
- Chaque article a sa propre image. Sans image, comportement à demander : la maquette ne le montre pas.
- Sans JavaScript, tous les articles sont listés.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `pu25` : `.sv26 .d6on::before,
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `n029` : `.un32 .im32 img` → `n029 18s ease-in-out infinite alternate`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`
- `bl31` : `.tu32>.f-32` → `bl31 13s ease-in-out infinite alternate`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `Blog`.
- Un seul `h1`, adresse canonique, fil d’Ariane si la maquette en montre un.

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, image, couleur ou effet absent de la maquette.
- Aucun texte visible écrit dans un gabarit, une classe ou un fichier JavaScript.
- Aucun attribut `style` dans un gabarit. Aucune bibliothèque ajoutée.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Avant le commit, relis ton code

- [ ] Toutes les sections sont présentes, dans l’ordre.
- [ ] Chaque texte de `textes.json` et chaque texte des états interactifs a sa clé.
- [ ] Chaque interaction et chaque `@keyframes` de ce prompt existe.
- [ ] Tous les points de rupture de la fiche sont repris.
- [ ] Prix et coordonnées viennent du catalogue et des réglages.
- [ ] Les écarts et les oublis sont écrits dans le rapport.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais **un** commit :

`feat(blog): ajoute la page du blog`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
