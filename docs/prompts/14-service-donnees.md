# Prompt 14. Service : analyse de données

Adresse : `/analyse-ingenierie-donnees-data-science`. Branche : `feature/14-service-donnees`.

## Objectif

Développer la page Analyse de données avec le modèle commun.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/10-service-donnees/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/12-tarifs/textes.json` : les formules sont les mêmes
- les gabarits et styles créés au prompt 08 : réutilise-les, ne les recopie pas

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/service-data.php`
2. `public/assets/images/services/data/`
3. `templates/site/pages/service/data.html.php`, puis un fichier par section propre
4. `public/assets/styles/pages/service-data.css` : seulement ce qui n’est pas commun
5. `public/assets/js/modules/month-chart.js`, `stock-planner.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Vos chiffres, enfin d’accord

- classes : `h16`
- textes relevés : 22 (`textes.json`, entrée 0)
- images : `sv48.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Touchez un mois, il s’explique

- classes : `r23`
- textes relevés : 26 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `yf0` : « J an »
  - `button` click → `yf1` : « F év »
  - `button` click → `yf2` : « M ar »
  - `button` click → `yf3` : « A vr »
  - `button` click → `yf4` : « M ai »
  - `button` click → `yf5` : « J uin »
  - `button` click → `yf6` : « J uil »
  - `button` click → `yf7` : « A oû »
  - `button` click → `yf8` : « S ep »
  - `button` click → `yf9` : « O ct »
  - `button` click → `yf10` : « N ov »
  - `button` click → `yf11` : « D éc »

### 3. Trois logiciels, un seul chiffre

- classes : `nx nuit fl8` ; ancre `#methode`
- textes relevés : 96 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 4 repères `data-pas`

### 4. Commandez avant d’en manquer

- classes : `z23`
- textes relevés : 8 (`textes.json`, entrée 3)
- apparition (`data-v`) : `t`
- interactions :
  - `input` change → `sf` : « aria-label="Jour de la commande" »

### 5. Compris avec votre tableau

- classes : `c18 c19`
- textes relevés : 14 (`textes.json`, entrée 4)
- apparition (`data-v`) : `m`, `t`

### 6. On commence par vos questions

- classes : `p20 p21`
- textes relevés : 17 (`textes.json`, entrée 5)
- images : `sv49.webp`
- apparition (`data-v`) : `m`, `t`

### 7. Avancez étape par étape

- classes : `t16` ; ancre `#tarifs`
- textes relevés : 26 (`textes.json`, entrée 6)
- apparition (`data-v`) : `m`, `t`

### 8. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 13 (`textes.json`, entrée 7)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 9. Voyez ce que cela donne

- classes : `u16`
- textes relevés : 21 (`textes.json`, entrée 8)
- apparition (`data-v`) : `t`

### 10. Parlons de votre tableau.

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 9)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Touchez un mois** : constantes `YM`, `YV`, `YA`, `YR`. Total, écart sur un an, trois barres en pourcentage de 26. Juin au départ.
- **Commandez avant d’en manquer** : curseur `s3d` (18 au départ), livraison 8 jours après, stock 60, vente de 3 par jour, 30 jours. Trois états : trop tard, un peu tôt si le reste dépasse 21, bon moment. Textes `s1`, `s2`, `s3`.
- **Trois logiciels, un seul chiffre** : récit par étapes.
- **Tarifs** : formules du service `data`, lues dans le catalogue. Bouton vers `/contact?service=data&offre=…`.
- **Réalisations liées** : seulement si la maquette de cette page en montre, et si l’option du dashboard est active.
- **Formulaire** : source `page`, service `data`.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `msaut` : `.st16 u` → `msaut 5s infinite` ; `.c18 .g16` → `msaut 6s infinite`
- `gt20` : `.do21 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite` ; `.rg23 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite`
- `zoom20` : `.pi20>img` → `zoom20 16s ease-in-out infinite alternate` ; `.ph23>img` → `zoom20 16s ease-in-out infinite alternate`
- `ra22` : `.ex23.d3a .gr23,
- `rb22` : `.ex23.d3b .gr23,
- `mb23` : `.kb23 i,
- `ml23` : `.kf23 i,
- `mp23` : `.kp23 .o` → `mp23 2.6s ease-in-out infinite alternate`
- `mt23` : `.tr23 div` → `mt23 5s ease-in-out calc(var(--i)*-1.4s) infinite alternate`
- `mg23` : `.go23` → `mg23 2.2s ease-in-out infinite alternate`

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

`feat(services): ajoute la page analyse de données`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
