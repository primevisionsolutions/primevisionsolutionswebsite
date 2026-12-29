# Prompt 22. Page Carrières

Adresse : `/carrieres`. Branche : `feature/22-carrieres`.

## Objectif

Lister les offres d’emploi ouvertes.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/18-carrieres/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/carrieres.php`
2. `public/assets/images/carrieres/`
3. `src/Career/Dto/JobOfferCard.php`, `src/Career/Service/JobOfferDirectory.php`
4. `src/Career/Command/SeedJobOffersCommand.php` : sept postes. Trois ont leur texte complet, dans `19-offre-a`, `-b`, `-c`. **Les quatre autres** : crée-les en brouillon avec les seules données de la liste, puis signale-les.
5. `src/Career/Controller/Site/JobOfferListController.php`
6. `templates/site/pages/careers/index.html.php`, puis un fichier par section
7. `public/assets/styles/pages/careers.css`
8. `public/assets/js/modules/job-filter.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Votre prochain bureau est à Paris

- classes : `ca34`
- textes relevés : 12 (`textes.json`, entrée 0)
- images : `sv69.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`

### 2. Les postes ouverts

- classes : `pt34` ; ancre `#offres`
- textes relevés : 99 (`textes.json`, entrée 1)
- interactions :
  - `button` click → `fige` : « … »
  - `input` input → `x7qi` : «  »
  - `select` change → `x7ki` : «  »
  - `select` change → `x7ci` : «  »
  - `button` click → `x7z` : « Tout afficher »

### 3. Ce que vous trouverez ici

- classes : `av34`
- textes relevés : 10 (`textes.json`, entrée 2)
- apparition (`data-v`) : `m`

### 4. Du CV au premier jour

- classes : `et34`
- textes relevés : 16 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran

## Comportement et données

- Constante `OF7` : équipe, compétences, texte de recherche. Filtres par mot, équipe et compétence.
- Compteur accordé, « Tout afficher », message si rien ne correspond.
- Les nombres écrits en toutes lettres (« sept postes ») suivent le nombre réel d’offres publiées.
- Avantages : textes de la maquette, à confirmer par le client (C1).

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `pu25` : `.sv26 .d6on::before` → `pu25 3s ease-in-out infinite` ; `.av34 dt::before` → `pu25 4s ease-in-out infinite`
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`
- `bl31` : `.mo34 .f-34,
- `et34` : `.bl34 li>i` → `et34 8s linear infinite`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`.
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

`feat(carrieres): ajoute la page des carrières`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
