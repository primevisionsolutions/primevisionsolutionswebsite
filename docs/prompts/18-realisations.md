# Prompt 18. Page Réalisations

Adresse : `/realisations`. Branche : `feature/18-realisations`.

## Objectif

Présenter les réalisations avec recherche, filtres et tri.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/14-realisations/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/realisations.php`
2. `public/assets/images/realisations/`
3. `src/Portfolio/Dto/ProjectCard.php`, `src/Portfolio/Service/ProjectDirectory.php`
4. `src/Portfolio/Command/SeedProjectsCommand.php` : les quatre prototypes, textes des maquettes 14 et 15
5. `src/Portfolio/Controller/Site/ProjectListController.php`
6. `templates/site/pages/projects/index.html.php`, puis un fichier par section
7. `public/assets/styles/pages/projects.css`
8. `public/assets/js/modules/project-filter.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Voyez notre travail

- classes : `rs29`
- textes relevés : 162 (`textes.json`, entrée 0)
- images : `sv62a.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `n9x0` : « Tous »
  - `button` click → `n9x1` : « Sites web »
  - `button` click → `n9x2` : « Applications »
  - `button` click → `n9x3` : « Assistants IA »
  - `button` click → `n9x4` : « Design »
  - `input` input → `n9qi` : «  »
  - `select` change → `n9ti` : «  »
  - `select` change → `n9si` : «  »
  - `button` click → `n9z` : « Tout afficher »
  - `button` click → `fige` : « … »

### 2. Pourquoi des prototypes ?

- classes : `h25 h26`
- textes relevés : 9 (`textes.json`, entrée 1)
- images : `sv61.webp`
- apparition (`data-v`) : `m`, `t`

### 3. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 9 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 4. Et votre site ?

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

- Adresses des quatre projets : celles des liens de `structure.html`, inchangées.
- Constante `PJ` : service, texte de recherche, technologies. Ordres : récents, anciens, alphabétique.
- Compteur accordé, « Tout afficher », message si rien ne correspond.
- Les cartes contiennent des écrans dessinés en HTML et CSS : reprends-les tels quels, un composant par projet, choisi par `demoKey`. Un projet sans `demoKey` montre sa première image.
- La section « Pourquoi des prototypes ? » reste : ce ne sont pas des clients.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `zoom20` : `.ph23>img` → `zoom20 16s ease-in-out infinite alternate`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `pu25` : `.sv26 .d6on::before,
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `wr29` : `.wr29 span` → `wr29 1.4s ease-in-out infinite`
- `pl29` : `.pl29 .c` → `pl29 2.6s ease-in-out infinite` ; `.tb29 .ok` → `pl29 3s ease-in-out infinite`
- `tk29` : `.tk29 i` → `tk29 7s ease-in-out infinite alternate`
- `n029` : `.n0 img` → `n029 18s ease-in-out infinite alternate`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `CollectionPage`, `FAQPage`.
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

`feat(realisations): ajoute la page des réalisations`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
