# Prompt 16. Page Tarifs

Adresse : `/tarifs`. Branche : `feature/16-tarifs`.

## Objectif

Afficher et filtrer les vingt-quatre formules.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/12-tarifs/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/tarifs.php`
2. `public/assets/images/tarifs/`
3. `src/Catalog/Dto/PlanView.php`, `src/Catalog/Service/PlanDirectory.php`
4. `src/Page/Controller/Site/PricingController.php`
5. `templates/site/pages/pricing/index.html.php`, puis un fichier par section
6. `public/assets/styles/pages/pricing.css`
7. `public/assets/js/modules/plan-filter.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Combien ça coûte ?

- classes : `ou31`
- textes relevés : 12 (`textes.json`, entrée 0)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`

### 2. Site web

- classes : `ct31`
- textes relevés : 261 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `input` input → `x4qi` : «  »
  - `select` change → `x4ki` : «  »
  - `select` change → `x4bi` : «  »
  - `select` change → `x4si` : «  »
  - `button` click → `x4x0` : « Site web dès 790 € »
  - `button` click → `x4x1` : « Boutique en ligne dès 1 900 € »
  - `button` click → `x4x2` : « Application sur mesure dès 2 900 € »
  - `button` click → `x4x3` : « Application mobile dès 3 900 € »
  - `button` click → `x4x4` : « Assistant IA dès 990 € »
  - `button` click → `x4x5` : « Analyse de données dès 1 900 € »
  - `button` click → `x4x6` : « Design UI/UX dès 690 € »
  - `button` click → `x4x7` : « Maintenance dès 49 € »
  - `button` click → `x4z` : « Tout afficher »
  - `button` click → `fige` : « … »

### 3. Pourquoi « à partir de » ?

- classes : `fc31`
- textes relevés : 16 (`textes.json`, entrée 2)
- images : `sv64.webp`
- apparition (`data-v`) : `m`, `t`

### 4. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 11 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 5. Et pour votre projet ?

- classes : `u16 u26`
- textes relevés : 6 (`textes.json`, entrée 4)

### 6. Parlons de votre projet.

- classes : `aucune` ; ancre `#devis`
- textes relevés : 10 (`textes.json`, entrée 5)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- Données : catalogue en base. La constante `TF` sert à vérifier noms, ordre et textes de recherche.
- **Recherche** : sans accents ni majuscules, tous les mots exigés.
- **Budget** : `a` ≤ 1 500, `b` de 1 500 à 4 000, `c` > 4 000, `m` par mois, `p` formules mises en avant. Les forfaits mensuels sont exclus de `a`, `b`, `c`.
- **Tri** : ordre conseillé, prix croissant, prix décroissant. Les forfaits mensuels viennent après.
- Cartes de service `x4x0` à `x4x7` : un second clic retire le filtre.
- Compteur accordé, « Tout afficher », message si rien ne correspond.
- Ancres `#web`, `#shop`… conservées : d’autres pages y mènent.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `pu25` : `.sv26 .d6on::before,
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `n029` : `.ph31 img` → `n029 18s ease-in-out infinite alternate`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`
- `bl31` : `.ou31>.f-31` → `bl31 14s ease-in-out infinite alternate`
- `rl31` : `.rl31>div` → `rl31 21s cubic-bezier(.7,0,.2,1) infinite`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `OfferCatalog` avec les prix réels, `FAQPage`.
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

`feat(tarifs): ajoute la page des tarifs`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
