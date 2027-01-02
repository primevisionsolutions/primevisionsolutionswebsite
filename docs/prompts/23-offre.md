# Prompt 23. Modèle d’une offre d’emploi

Adresse : `/carrieres/{slug}`. Branche : `feature/23-offre`.

## Objectif

Un **modèle unique** pour toutes les offres, avec le formulaire de candidature.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/19-offre-a/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- les trois exemples `19-offre-a`, `-b`, `-c`
- `docs/05-REGLES-METIER.md`, « Candidatures »
- `reference/site-actuel/src/Cms/careers.php`, lignes 670 à 800

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/offre.php`, `formulaires.php` et `emails.php` complétés
2. `src/Career/Dto/JobOfferView.php`, `ApplicationInput.php`
3. `src/Career/Form/ApplicationForm.php`
4. `src/Career/Service/CvInspector.php` : extension, type MIME et signature
5. `src/Career/Service/ApplicationRecorder.php`, `ApplicationMailer.php`
6. `src/Career/Controller/Site/JobOfferController.php`
7. `templates/email/application_team.*.php`, `application_candidate.*.php`
8. `templates/site/pages/job-offer/show.html.php`, `_facts`, `_body`, `_form`, `_others`
9. `public/assets/styles/pages/job-offer.css`
10. `public/assets/js/modules/cv-field.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Designer UI/UX (H/F)

- classes : `oe35`
- textes relevés : 5 (`textes.json`, entrée 0)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran

### 2. Le poste

- classes : `co35`
- textes relevés : 37 (`textes.json`, entrée 1)
- interactions :
  - `button` click → `fige` : « … »

### 3. Postuler

- classes : `fo35` ; ancre `#postuler`
- textes relevés : 23 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `form` submit → `x8v` : « Civilité, facultatif Mme M. Prénom Nom E-mail Téléphone Votr »
  - `div` dragover → `x8o` : « … … Retirer ce fichier … Un message  »
  - `div` dragleave → `x8l` : « … … Retirer ce fichier … Un message  »
  - `input` change → `x8i` : « name="cv" »
  - `button` click → `x8r` : « Retirer ce fichier »

## Comportement et données

- **Champ CV** : choix ou dépôt, nom et taille affichés, « Retirer ce fichier », deux messages d’erreur. Fonctions `x8i`, `x8o`, `x8l`, `x8r`.
- Le CV est déplacé dans son dossier **après** la validation. Si l’enregistrement échoue, il est supprimé.
- Après un envoi réussi : redirection vers la même page, `#postuler`, message affiché une fois.
- Offre fermée : la maquette ne montre pas cet état. Demande.
- « D’autres postes » : trois offres publiées, même équipe d’abord. « Voir les sept postes » suit le nombre réel.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `pu25` : `.sv26 .d6on::before` → `pu25 3s ease-in-out infinite` ; `.pa35 .bf i,
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`
- `bl31` : `.he35>.f-35,

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `JobPosting`, `BreadcrumbList`.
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

`feat(carrieres): ajoute le modèle d’une offre et la candidature`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
