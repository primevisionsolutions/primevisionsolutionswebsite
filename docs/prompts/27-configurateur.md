# Prompt 27. Page Configurateur de style

Adresse : `/configurateur-style`. Branche : `feature/27-configurateur`.

## Objectif

Trouver le style d’un site en six questions en images.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/23-configurateur/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/site-actuel/pages/atelier-lead.php`

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `public/assets/fonts/` : quatre polices à télécharger, le client l’a autorisé. Même méthode qu’au prompt 02, avec leurs licences.
   - Feuille à lire : `https://fonts.googleapis.com/css2?family=Manrope:wght@500;700&family=Playfair+Display:wght@500;600&family=Space+Grotesk:wght@500;600&family=Nunito:wght@500;700&display=swap`
   - Leurs `@font-face` vont dans `style-preview.css` : elles ne sont chargées que sur cette page.
2. `config/content/configurateur.php`
3. `public/assets/images/configurateur/`
4. `src/Estimate/Dto/StyleChoice.php`, `src/Estimate/Service/StyleLeadSource.php`
5. `src/Page/Controller/Site/StylePageController.php`
6. `templates/site/pages/style/index.html.php`, un fichier par question, `_preview.html.php`
7. `public/assets/styles/pages/style.css`, `style-preview.css`
8. `public/assets/js/modules/style-finder.js`, `style-preview.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Quel site vous ressemble ?

- classes : `ou28`
- textes relevés : 145 (`textes.json`, entrée 0)
- images : `sv56a.webp`, `sv56b.webp`, `sv56c.webp`, `sv56d.webp`, `sv57a.webp`, `sv57b.webp`, `sv57c.webp`, `sv57d.webp`, `sv58a.webp`, `sv58b.webp`, `sv58c.webp`, `sv58d.webp`, `sv59a.webp`, `sv59b.webp`, `sv59c.webp`, `sv59d.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `n8go0` : « 1 Activité »
  - `button` click → `n8go1` : « 2 Ambiance »
  - `button` click → `n8go2` : « 3 Couleur »
  - `button` click → `n8go3` : « 4 Caractère »
  - `button` click → `n8go4` : « 5 Mise en page »
  - `button` click → `n8go5` : « 6 Contenus »
  - `button` click → `n8h00` : « Orsel Conseil Décider plus vite, avec les bons chiffres. Pre »
  - `button` click → `n8h01` : « Couverture Meyran Un toit sain, pour trente ans. Demander un »
  - `button` click → `n8h02` : « Rive et Lin Le lin lavé, prêt à vivre. Voir la collection Bo »
  - `button` click → `n8h03` : « Cabinet Belvaux Retrouvez le mouvement. Réserver une séance  »
  - `button` click → `n8hz` : « Choisissez pour moi »
  - `button` click → `n8h10` : « … … … Clair Lumineux et rassurant »
  - `button` click → `n8h11` : « … … … Nuit Moderne et contrasté C »
  - `button` click → `n8h12` : « … … … Papier Chaleureux et soigné »
  - `button` click → `n8h13` : « … … … Dégradé Vivant et coloré Ch »
  - `button` click → `n8ar` : « Question précédente »
  - `button` click → `n8h20` : « … … … Bleu roi Choisir Choisi »
  - `button` click → `n8h21` : « … … … Émeraude Choisir Choisi »
  - `button` click → `n8h22` : « … … … Indigo Choisir Choisi »
  - `button` click → `n8h23` : « … … … Terre cuite Choisir Choisi »
  - `button` click → `n8h24` : « … … … Cuivre Choisir Choisi »
  - `button` click → `n8h25` : « … … … Sauge Choisir Choisi »
  - `button` click → `n8h26` : « … … … Bordeaux Choisir Choisi »
  - `button` click → `n8h27` : « … … … Océan Choisir Choisi »
  - `button` click → `n8h30` : « … … … Moderne Net et direct Chois »
  - `button` click → `n8h31` : « … … … Élégant Raffiné, sans arron »
  - `button` click → `n8h32` : « … … … Précis Technique et structu »
  - `button` click → `n8h33` : « … … … Doux Rond et accueillant Ch »
  - `button` click → `n8h40` : « … … … Texte et photo Équilibrée,  »
  - `button` click → `n8h41` : « … … … Grande image Votre photo en »
  - `button` click → `n8h42` : « … … … Magazine Un grand titre, un »
  - `button` click → `n8f0` : « … … Chiffres clés Ajouter Ajouté »
  - `button` click → `n8f1` : « Galerie photo Ajouter Ajouté »
  - `button` click → `n8f2` : « … Avis clients Ajouter Ajouté »
  - `button` click → `n8f3` : « Mer. 14 h 30 Créneau réservé en ligne Rendez-vous Ajouter Aj »
  - `button` click → `n8f4` : « … … Tarifs Ajouter Ajouté »
  - `button` click → `n8f5` : « … … Questions fréquentes Ajouter Ajouté »
  - `button` click → `n8f6` : « … Assistant Ajouter Ajouté »
  - `button` click → `n8f7` : « Français English Langues Ajouter Ajouté »
  - `button` click → `n8go6` : « Voir mon site »
  - `input` input → `n8ni` : «  »
  - `button` click → `n8db0` : « Ordinateur »
  - `button` click → `n8db1` : « Tablette »
  - `button` click → `n8db2` : « Téléphone »
  - `button` click → `n8z` : « Tout recommencer »
  - `button` click → `fige` : « … »

### 2. Du style au vrai site

- classes : `h25 h26`
- textes relevés : 9 (`textes.json`, entrée 1)
- images : `sv60.webp`
- apparition (`data-v`) : `m`, `t`

### 3. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 9 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 4. Et le budget ?

- classes : `u16 u26`
- textes relevés : 6 (`textes.json`, entrée 3)

### 5. Recevez votre maquette.

- classes : `aucune` ; ancre `#devis`
- textes relevés : 19 (`textes.json`, entrée 4)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre style … Votre nom Votre e-mail Type de projet »

## Comportement et données

- Six questions : activité, ambiance, couleur, caractère, mise en page, contenus. Puis le résultat.
- Constantes `A8` (quatre activités), `P8` (huit couleurs), `B8` (huit contenus), `L8` (noms), `CR`, `AP`, `OP`, `H`.
- Une réponse choisie mène à la question suivante après 650 ms. La sixième question accepte plusieurs réponses et avance par son bouton.
- Une étape déjà vue se rouvre ; une étape à venir est inactive. Après le résultat, changer une réponse y ramène.
- L’activité propose une couleur, sauf si le visiteur en a choisi une.
- Aperçu sur trois tailles d’écran `n8d`, « Au hasard », « Recommencer ».
- Nom et adresse d’exemple calculés à partir de la saisie, affichés comme texte.
- Entreprises, chiffres et avis de `A8` sont fictifs : la maquette les présente comme un exemple, garde cette présentation.
- Envoi à `/atelier-lead`, source `style_config`, avec le résumé `n8re` reconstruit par le serveur.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `zoom20` : `.ph23>img` → `zoom20 16s ease-in-out infinite alternate`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `pu25` : `.sv26 .d6on::before,
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `bo28` : `.bo28` → `bo28 .6s cubic-bezier(.2,.8,.2,1)`
- `qu28` : `.qu28` → `qu28 .5s cubic-bezier(.2,.8,.2,1)`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `WebApplication`, `FAQPage`.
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

`feat(configurateur): ajoute le configurateur de style`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
