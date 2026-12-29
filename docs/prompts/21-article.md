# Prompt 21. Modèle d’un article

Adresse : `/blog/{slug}`. Branche : `feature/21-article`.

## Objectif

Un **modèle unique** pour tous les articles.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/17-article-a/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- les trois exemples : `17-article-a`, `17-article-b`, `17-article-c`. Chaque bloc rencontré correspond à un type créé au prompt 04

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/article.php` : titres fixes du modèle
2. `src/Blog/Dto/ArticleView.php`, `src/Blog/Service/ArticleViewFactory.php`, `TableOfContents.php`, `RelatedArticles.php`
3. `src/Blog/Controller/Site/ArticleController.php`
4. `templates/site/pages/article/show.html.php`, `_header`, `_summary`, `_share`, `_related`
5. `templates/site/components/block/` : un gabarit par type de bloc
6. `public/assets/styles/pages/article.css`
7. `public/assets/js/modules/share.js`, `table-of-contents.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Ce que coûte un site sans suivi

- classes : `en33`
- textes relevés : 9 (`textes.json`, entrée 0)
- images : `sv65.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran

### 2. Pourquoi un site s’use

- classes : `ar33`
- textes relevés : 78 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `button` click → `x6p` : « Copier le lien »
  - `button` click → `x6s` : « Autres options »
  - `button` click → `fige` : « … »

### 3. À lire aussi

- classes : `su33`
- textes relevés : 17 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran

### 4. Et votre site, où en est-il ?

- classes : `u16 u26`
- textes relevés : 6 (`textes.json`, entrée 3)

### 5. Parlons de votre projet.

- classes : `aucune` ; ancre `#devis`
- textes relevés : 10 (`textes.json`, entrée 4)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Sommaire** : construit à partir des titres 2, avec des ancres stables. Une version pour ordinateur, une pour téléphone.
- **Partage** : liens simples vers LinkedIn, Facebook, X, WhatsApp et e-mail. Aucun script extérieur. « Copier le lien » et « Autres options » : fonctions `x6p` et `x6s`. Le second n’apparaît que si l’appareil le permet.
- **Encadré de service** : prix du catalogue.
- **À lire aussi** : articles choisis, puis même sujet, puis plus récents. Trois au plus, jamais l’article lui-même.
- Auteur : personne choisie, sinon « l’équipe Prime Vision Solutions ».
- Article absent, brouillon ou futur : 404, sauf aperçu d’un compte connecté.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `pu25` : `.sv26 .d6on::before,
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`
- `bl31` : `.fo33>.f-33,

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BlogPosting`, `BreadcrumbList`, `FAQPage` si l’article a des questions.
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

`feat(blog): ajoute le modèle d’un article`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
