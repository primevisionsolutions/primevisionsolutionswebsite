# Prompt 13. Service : assistant IA et automatisation

Adresse : `/chatbot-ia-et-automatisation`. Branche : `feature/13-service-assistant`.

## Objectif

Développer la page Assistant IA et automatisation avec le modèle commun.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/09-service-assistant/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/12-tarifs/textes.json` : les formules sont les mêmes
- les gabarits et styles créés au prompt 08 : réutilise-les, ne les recopie pas

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/service-ai.php`
2. `public/assets/images/services/ai/`
3. `templates/site/pages/service/ai.html.php`, puis un fichier par section propre
4. `public/assets/styles/pages/service-ai.css` : seulement ce qui n’est pas commun
5. `public/assets/js/modules/answer-check.js`, `task-chain.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Il répond, même quand vous dormez

- classes : `h16`
- textes relevés : 16 (`textes.json`, entrée 0)
- images : `sv46.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Il vérifie avant de répondre

- classes : `r22`
- textes relevés : 26 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `zqf0` : « Le petit-déjeuner finit à quelle heure ? »
  - `button` click → `zqf1` : « Je peux venir avec mon chien ? »
  - `button` click → `zqf2` : « Vous me faites moitié prix ? »
  - `button` click → `zqf3` : « Il y a une piscine ? »
  - `button` click → `zhm` : « − »
  - `button` click → `zhp` : « + »

### 3. Une nuit à l’Hôtel Solane

- classes : `nx nuit fl8` ; ancre `#nuit`
- textes relevés : 118 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 4 repères `data-pas`

### 4. Une demande arrive, le reste suit

- classes : `z22`
- textes relevés : 16 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `zlan` : « … »

### 5. Compris avec votre assistant

- classes : `c18 c19`
- textes relevés : 14 (`textes.json`, entrée 4)
- apparition (`data-v`) : `m`, `t`

### 6. On le forme à votre métier

- classes : `p20 p21`
- textes relevés : 17 (`textes.json`, entrée 5)
- images : `sv47.webp`
- apparition (`data-v`) : `m`, `t`

### 7. Trois offres, un prix de départ clair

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

### 9. Discutez avec un assistant

- classes : `u16`
- textes relevés : 23 (`textes.json`, entrée 8)
- apparition (`data-v`) : `t`

### 10. Parlons de votre assistant.

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 9)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Il vérifie avant de répondre** : quatre questions `QR`, source surlignée. Boutons `zhm` et `zhp` : heure du petit-déjeuner, liste `HB`, de 9 h à 11 h.
- **Une nuit à l’Hôtel Solane** : récit par étapes, exemple fictif.
- **Une demande arrive, le reste suit** : quatre tâches, une toutes les 900 ms, textes `zlal` et `zlat`.
- Aucune vraie IA n’est appelée. Le lien « Discutez avec un assistant » garde l’adresse de la maquette.
- **Tarifs** : formules du service `ai`, lues dans le catalogue. Bouton vers `/contact?service=ai&offre=…`.
- **Réalisations liées** : seulement si la maquette de cette page en montre, et si l’option du dashboard est active.
- **Formulaire** : source `page`, service `ai`.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `msaut` : `.st16 u` → `msaut 5s infinite` ; `.c18 .g16` → `msaut 6s infinite`
- `gt20` : `.do21 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite` ; `.re22 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite`
- `zoom20` : `.pi20>img` → `zoom20 16s ease-in-out infinite alternate` ; `.ph22>img` → `zoom20 16s ease-in-out infinite alternate`
- `fx21` : `.gr22 .o` → `fx21 5s infinite`
- `bt21` : `.mt22 .bo21 span` → `bt21 2.4s ease-in-out infinite alternate`
- `fx21b` : `.gr22 .o` → `fx21b`
- `m322` : `.cv22 .ch22 .v:nth-child(3)` → `m322`
- `m422` : `.cv22 .ch22 p:nth-child(4)` → `m422`
- `m522` : `.ok22` → `m522`
- `ra22` : `.fl22 .ra p` → `ra22 .5s cubic-bezier(.2,.8,.2,1) both`
- `rb22` : `.fl22 .rb p` → `rb22 .5s cubic-bezier(.2,.8,.2,1) both`
- `go22` : `.zt22 li.go>i` → `go22 .45s ease-in-out infinite alternate`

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

`feat(services): ajoute la page assistant IA et automatisation`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
