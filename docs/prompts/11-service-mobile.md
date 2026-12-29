# Prompt 11. Service : application mobile

Adresse : `/developpement-application-mobile-ios-android`. Branche : `feature/11-service-mobile`.

## Objectif

Développer la page Application mobile avec le modèle commun.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/07-service-mobile/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/12-tarifs/textes.json` : les formules sont les mêmes
- les gabarits et styles créés au prompt 08 : réutilise-les, ne les recopie pas

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/service-mobile.php`
2. `public/assets/images/services/mobile/`
3. `templates/site/pages/service/mobile.html.php`, puis un fichier par section propre
4. `public/assets/styles/pages/service-mobile.css` : seulement ce qui n’est pas commun
5. `public/assets/js/modules/offline-demo.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Une place dans leur poche

- classes : `h16`
- textes relevés : 36 (`textes.json`, entrée 0)
- images : `sv41.webp`, `sv43a.webp`, `sv43b.webp`, `sv43c.webp`, `sv43d.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Ce qu’un téléphone sait faire de plus

- classes : `nx nuit fl8` ; ancre `#possible`
- textes relevés : 60 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 4 repères `data-pas`

### 3. Sans réseau, le travail continue

- classes : `r20`
- textes relevés : 19 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `ntf` : « … »
  - `button` click → `tf0` : « Photo de la chaudière … »
  - `button` click → `tf1` : « Relevé de pression … »
  - `button` click → `tf2` : « Signature du client … »
  - `button` click → `rz` : « Recommencer »

### 4. Avez-vous besoin d’une application ?

- classes : `x20`
- textes relevés : 12 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `m`, `t`

### 5. Livrée prête à télécharger

- classes : `c18 c19`
- textes relevés : 14 (`textes.json`, entrée 4)
- apparition (`data-v`) : `m`, `t`

### 6. De l’idée au bouton « Obtenir »

- classes : `p20`
- textes relevés : 15 (`textes.json`, entrée 5)
- images : `sv42.webp`
- apparition (`data-v`) : `m`, `t`

### 7. Trois tailles d’application

- classes : `t16` ; ancre `#tarifs`
- textes relevés : 31 (`textes.json`, entrée 6)
- apparition (`data-v`) : `m`, `t`

### 8. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 13 (`textes.json`, entrée 7)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 9. Prenez-la en main

- classes : `u16`
- textes relevés : 27 (`textes.json`, entrée 8)
- apparition (`data-v`) : `t`

### 10. Parlons de votre application.

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 9)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Ce qu’un téléphone sait faire de plus** : récit par étapes.
- **Sans réseau, le travail continue** : réseau `nt`, trois tâches `tk` (0 à faire, 1 en attente, 2 reçue ; départ `[1,0,0]`). Au retour du réseau, les tâches en attente partent. Textes : constantes `TK`, `ntl`, `ntm`, `bt`. Bouton « Recommencer ».
- **Tarifs** : formules du service `mobile`, lues dans le catalogue. Bouton vers `/contact?service=mobile&offre=…`.
- **Réalisations liées** : seulement si la maquette de cette page en montre, et si l’option du dashboard est active.
- **Formulaire** : source `page`, service `mobile`.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `msaut` : `.st16 u` → `msaut 5s infinite` ; `.c18 .g16` → `msaut 6s infinite`
- `gt20` : `.fi20 .o` → `gt20 6s cubic-bezier(.2,1.4,.4,1) infinite` ; `.st20 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite`
- `n120` : `.pl20 .n1` → `n120 10s cubic-bezier(.2,.8,.2,1) infinite`
- `n220` : `.pl20 .n2,
- `zoom20` : `.ph20>img,
- `n320` : `.vk20 .nf20` → `n320 6s cubic-bezier(.2,.8,.2,1) infinite`
- `sc20` : `.qr20>i` → `sc20 2.6s ease-in-out infinite alternate`
- `rt20` : `.rt20` → `rt20 7s ease-in-out infinite`
- `pn20` : `.pn20` → `pn20 1.6s ease-in-out infinite alternate`
- `vs20` : `.vs20>i,
- `cl20` : `.mi20 .n,
- `bd20` : `.off .bd20` → `bd20 1.8s ease-in-out infinite alternate`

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

`feat(services): ajoute la page application mobile`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
