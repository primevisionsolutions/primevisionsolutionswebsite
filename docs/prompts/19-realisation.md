# Prompt 19. Modèle d’une réalisation

Adresse : `/realisations/{slug}`. Branche : `feature/19-realisation`.

## Objectif

Un **modèle unique** pour toutes les réalisations, présentes et futures.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/15-realisation-restopilot/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- les quatre exemples : `15-realisation-restopilot`, `15-realisation-b`, `15-realisation-c`, `15-realisation-d`. Le modèle doit rendre les quatre sans cas particulier

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/realisation.php` : titres fixes du modèle
2. `src/Portfolio/Dto/ProjectView.php`, `src/Portfolio/Service/ProjectViewFactory.php`, `RelatedProjects.php`
3. `src/Portfolio/Controller/Site/ProjectController.php`
4. `templates/site/pages/project/show.html.php`, `_gallery`, `_facts`, `_body`, `_related`
5. `templates/site/components/project-demo/` : un composant par `demoKey`
6. `public/assets/styles/pages/project.css`, puis `project-demos.css`
7. `public/assets/js/modules/gallery.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Une application de gestion pour les restaurants

- classes : `rz30`
- textes relevés : 85 (`textes.json`, entrée 0)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `button` click → `x3a` : «  »
  - `button` click → `x3b` : «  »

### 2. Le contexte

- classes : `co3z`
- textes relevés : 32 (`textes.json`, entrée 1)
- interactions :
  - `button` click → `fige` : « … »

### 3. Autres réalisations

- classes : `su30`
- textes relevés : 15 (`textes.json`, entrée 2)

### 4. Parlons de votre projet.

- classes : `aucune` ; ancre `#devis`
- textes relevés : 10 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Galerie** : `x3a` et `x3b`, précédent et suivant, position annoncée « 1 sur 4 », flèches du clavier. Elle affiche une démonstration dessinée ou des images.
- **Fiche** : service, secteur, durée, technologies, prix de départ du service. Une donnée vide retire sa ligne.
- Phrase « Projet de démonstration… » obligatoire si `kind` vaut `prototype`.
- **Liens** : autres réalisations et articles, selon les options du dashboard.
- Projet absent ou en brouillon : 404.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `pu25` : `.sv26 .d6on::before` → `pu25 3s ease-in-out infinite`
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `pl29` : `.pl29 .c` → `pl29 2.6s ease-in-out infinite`
- `tk29` : `.tk29 i` → `tk29 7s ease-in-out infinite alternate`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`
- `vz30` : `.vz30 figure` → `vz30 .6s cubic-bezier(.2,.8,.2,1)`
- `bl30` : `.bl30>svg` → `bl30 12s ease-in-out infinite alternate`
- `fv30` : `.fv30.am` → `fv30 2.8s ease-in-out infinite`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `CreativeWork`.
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

`feat(realisations): ajoute le modèle d’une réalisation`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
