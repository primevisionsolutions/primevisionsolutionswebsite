# Prompt 08. Service : création de site web

Adresse : `/creation-site-web`. Branche : `feature/08-service-site-web`.

## Objectif

Développer la première page de service **et le modèle commun aux huit** : ouverture, récit par étapes, tarifs, éléments compris, liens, questions.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/04-service-site-web/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/12-tarifs/textes.json` : les formules sont les mêmes

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/service-web.php`
2. `public/assets/images/services/web/`
3. `src/Catalog/Contract/ServicePageInterface.php`, `src/Catalog/Service/ServicePages.php` : lien entre un code de service et son gabarit
4. `src/Page/Controller/Site/ServiceController.php` : une route par service, un seul contrôleur
5. `templates/site/pages/service/_layout.html.php`, `_hero.html.php`, `_story.html.php`, `_included.html.php`, `_plans.html.php`, `_next.html.php`
6. `public/assets/styles/pages/service.css` : blocs communs aux services
7. `templates/site/pages/service/web.html.php`, puis un fichier par section propre
8. `public/assets/styles/pages/service-web.css`
9. `public/assets/js/modules/before-after.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Le site web qui donne envie de vous choisir

- classes : `h16`
- textes relevés : 42 (`textes.json`, entrée 0)
- images : `msite1.webp`, `msite2.webp`, `msite3.webp`, `sv26b.webp`, `sv27.webp`, `sv31.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Votre site prend forme sous vos yeux

- classes : `nx nuit fl8` ; ancre `#etapes`
- textes relevés : 128 (`textes.json`, entrée 1)
- images : `msite1.webp`, `msite2.webp`, `msite3.webp`, `sv27.webp`, `sv31.webp`, `sv32.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 4 repères `data-pas`

### 3. Tout ça est livré avec votre site

- classes : `i16` ; ancre `#compris`
- textes relevés : 61 (`textes.json`, entrée 2)
- images : `msite1.webp`, `msite2.webp`, `msite3.webp`, `sv27.webp`, `sv31.webp`
- apparition (`data-v`) : `m`, `t`

### 4. Vous avez déjà un site ?On garde le meilleur

- classes : `r16s`
- textes relevés : 58 (`textes.json`, entrée 3)
- images : `msite1.webp`, `msite2.webp`, `msite3.webp`, `sv27.webp`, `sv31.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `input` change → `bam` : « aria-label="Comparer l’ancien site et le nouveau" »

### 5. Des prix affichés, un devis sans surprise

- classes : `t16` ; ancre `#tarifs`
- textes relevés : 27 (`textes.json`, entrée 4)
- apparition (`data-v`) : `m`, `t`

### 6. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 13 (`textes.json`, entrée 5)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 7. Avant de vous lancer

- classes : `u16`
- textes relevés : 18 (`textes.json`, entrée 6)
- images : `msite2.webp`
- apparition (`data-v`) : `t`

### 8. Parlons de votre site

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 7)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Récit « Votre site prend forme sous vos yeux »** : étapes `data-pas`, exemple fictif Atelier Linden.
- **Avant et après** : curseur `bam`, valeur `ba` de départ 52, `clip-path: inset(0 0 0 X%)`. Utilisable au clavier.
- Les images 28, 29, 30, 33 et 34 seront remplacées plus tard (C5) : utilise celles de la maquette, chacune modifiable depuis le dashboard.
- **Tarifs** : formules du service `web`, lues dans le catalogue. Bouton vers `/contact?service=web&offre=…`.
- **Réalisations liées** : seulement si la maquette de cette page en montre, et si l’option du dashboard est active.
- **Formulaire** : source `page`, service `web`.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `mbat` : `.en16` → `mbat 5s ease-in-out infinite`
- `mavant` : `.on16 u:first-child,
- `mapres` : `.on16 u,
- `msaut` : `.pa16 u` → `msaut 5s infinite` ; `.cl16 .g16` → `msaut 6s infinite`
- `def16` : `.defile .l16` → `def16 18s ease-in-out infinite`
- `pop16` : `.nt16` → `pop16 18s infinite`
- `tel16` : `.ph16 .l16` → `tel16 18s ease-in-out infinite`
- `cli16` : `.fe16 .b1 i` → `cli16 1.1s steps(1) infinite`
- `chp16` : `.r16 span` → `chp16 6s ease-in-out infinite`
- `cur16` : `.cu16` → `cur16 6s cubic-bezier(.5,0,.2,1) infinite`
- `mel16` : `.m1` → `mel16 7s cubic-bezier(.2,.8,.2,1) infinite`
- `inv16` : `.ba16 i` → `inv16 3s ease-in-out infinite`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `Service` avec ses prix de départ, `BreadcrumbList`, `FAQPage`.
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

`feat(services): ajoute la page création de site web`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
