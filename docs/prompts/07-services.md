# Prompt 07. Page Services

Adresse : `/services`. Branche : `feature/07-services`.

## Objectif

Présenter les huit services et aider à choisir.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/03-services/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/services.php`
2. `public/assets/images/services/`
3. `src/Page/Controller/Site/ServicesController.php`
4. `templates/site/pages/services/index.html.php`, puis un fichier par section
5. `public/assets/styles/pages/services.css`
6. `public/assets/js/modules/need-finder.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Une seule équipe pour tout votre numérique

- classes : `h16 h17`
- textes relevés : 25 (`textes.json`, entrée 0)
- images : `sv35.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Dites-nous ce que vous voulez changer

- classes : `b17`
- textes relevés : 74 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `y0` : « Être trouvé et recevoir des demandes »
  - `button` click → `y1` : « Vendre mes produits en ligne »
  - `button` click → `y2` : « Voir mon projet avant de le lancer »
  - `button` click → `y3` : « Me passer enfin de mes tableurs »
  - `button` click → `y4` : « Être dans la poche de mes clients »
  - `button` click → `y5` : « Répondre vite, même le soir »
  - `button` click → `y6` : « Y voir clair dans mes chiffres »
  - `button` click → `y7` : « Ne plus m’inquiéter de la technique »

### 3. Être visible, et choisi

- classes : `g17`
- textes relevés : 61 (`textes.json`, entrée 2)
- apparition (`data-v`) : `m`, `t`

### 4. Gagner des heures chaque semaine

- classes : `nx nuit fl8 g17`
- textes relevés : 56 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `m`, `t`

### 5. Garder le cap, longtemps

- classes : `g17`
- textes relevés : 37 (`textes.json`, entrée 4)
- apparition (`data-v`) : `m`, `t`

### 6. Commencez petit. Ajoutez le reste quand il le faut

- classes : `q17`
- textes relevés : 13 (`textes.json`, entrée 5)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `m`, `t`

### 7. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 11 (`textes.json`, entrée 6)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 8. Par quoi commence-t-on ?

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 7)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Dites-nous ce que vous voulez changer** : huit phrases, une seule active (`y0` à `y7`, état `sv`). Sur téléphone, le résultat est ramené à l’écran.
- Les huit liens de services et leurs prix viennent du catalogue.
- La formulation des modifications incluses est au point C7 : reprends la maquette telle quelle.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `file13` : `.be17 .on button::after` → `file13 7s linear infinite`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `mbat` : `.ec17 .e4` → `mbat 5s ease-in-out infinite`
- `mavant` : `.p6 span:first-child,
- `mapres` : `.p6 span,
- `msaut` : `.lo17 b,
- `pop16` : `.nt16` → `pop16 18s infinite`
- `rou17` : `.ro17>span>span` → `rou17 20s cubic-bezier(.65,0,.2,1) infinite`
- `pop17` : `.n17` → `pop17 8s infinite`
- `des17` : `.fl17::after` → `des17 8s cubic-bezier(.65,0,.2,1) infinite`
- `cou17` : `.so17 span::before` → `cou17 2.8s ease-in infinite`
- `dep17` : `.kc.dp17` → `dep17 7s cubic-bezier(.65,0,.2,1) infinite`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `ItemList` des huit services, `FAQPage`.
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

`feat(services): ajoute la page des services`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
