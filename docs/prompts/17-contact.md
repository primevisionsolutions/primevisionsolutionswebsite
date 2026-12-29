# Prompt 17. Page Contact et devis

Adresse : `/contact`. Branche : `feature/17-contact`.

## Objectif

Recevoir une demande de devis en trois étapes.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/13-contact/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `docs/05-REGLES-METIER.md`, « Demandes »
- `reference/site-actuel/pages/contact.php`

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/contact.php`, `formulaires.php` complété
2. `public/assets/images/contact/`
3. `src/Lead/Enum/ProjectType.php`, `BudgetRange.php`, `Deadline.php`
4. `src/Lead/Dto/ContactRequest.php`, `src/Lead/Form/ContactRequestForm.php`, `src/Lead/Service/ContactPrefill.php`
5. `src/Lead/Controller/Site/ContactController.php`
6. `templates/site/pages/contact/index.html.php`, puis un fichier par section
7. `public/assets/styles/pages/contact.css`
8. `public/assets/js/modules/contact-steps.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Racontez-nous votre projet

- classes : `ho36`
- textes relevés : 12 (`textes.json`, entrée 0)
- images : `sv70.webp`
- apparition (`data-v`) : `t`

### 2. Votre demande

- classes : `de36` ; ancre `#demande`
- textes relevés : 66 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `form` submit → `x9v` : « Votre demande 1 Le service 2 Le projet 3 Vos coordonnées De  »
  - `button` click → `x9f0` : « 1 Le service »
  - `button` click → `x9f1` : « 2 Le projet »
  - `button` click → `x9f2` : « 3 Vos coordonnées »
  - `input` change → `x9si` : « name="service" »
  - `button` click → `x9c` : « Continuer »
  - `textarea` input → `x9pi` : « name="message" »
  - `select` change → `x9ti` : «  »
  - `select` change → `x9bi` : «  »
  - `select` change → `x9di` : «  »
  - `input` input → `x9ui` : « name="site" »
  - `button` click → `x9r` : « Retour »
  - `input` input → `x9ai` : « name="nom" »
  - `input` input → `x9gi` : « name="entreprise" »
  - `input` input → `x9mi` : « name="email" »
  - `input` input → `x9hi` : « name="tel" »
  - `input` change → `x9ci` : « name="consentement" »
  - `button` click → `fige` : « … »

### 3. Et ensuite ?

- classes : `su36`
- textes relevés : 16 (`textes.json`, entrée 2)
- apparition (`data-v`) : `m`

### 4. Encore en réflexion ?

- classes : `pe36`
- textes relevés : 4 (`textes.json`, entrée 3)

## Comportement et données

- Trois étapes : service, projet, coordonnées. État `x9n`, étape la plus avancée `x9x`. On revient librement en arrière, on n’avance qu’une étape valide.
- Messages d’erreur exacts : fonction `va`. Focus sur le premier champ en erreur, sur le titre à chaque changement d’étape.
- **Récapitulatif** en direct : objets `L` et `V`, projet coupé à 170 caractères.
- Sans JavaScript, les trois étapes sont visibles et le formulaire s’envoie en une fois.
- Le serveur contrôle tout de nouveau. En cas d’erreur, les saisies restent et l’étape fautive s’ouvre.
- Après l’envoi : `/contact?envoye=1`, message et référence gardés en session, affichés une seule fois. La maquette ne montre pas d’écran de confirmation séparé : utilise la zone `role="status"` de l’étape 3.
- La case de consentement et la ligne d’erreur suivent exactement la maquette.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `pu25` : `.sv26 .d6on::before` → `pu25 3s ease-in-out infinite` ; `.li34 .bf i` → `pu25 3s ease-in-out infinite`
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`
- `nw29` : `.nw` → `nw29 9s ease-in-out infinite alternate`
- `bl31` : `.bl36>.f-36,
- `pl36` : `.fe36 .pl36 dd` → `pl36 .5s cubic-bezier(.2,.8,.2,1)` ; `.pa36` → `pl36 .45s cubic-bezier(.2,.8,.2,1)`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `ContactPage`.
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

`feat(contact): ajoute la page contact et devis`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
