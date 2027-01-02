# Prompt 12. Service : design UI/UX

Adresse : `/design-ui-ux`. Branche : `feature/12-service-design`.

## Objectif

Développer la page Design UI/UX avec le modèle commun.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/08-service-design/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/12-tarifs/textes.json` : les formules sont les mêmes
- les gabarits et styles créés au prompt 08 : réutilise-les, ne les recopie pas

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/service-ux.php`
2. `public/assets/images/services/ux/`
3. `templates/site/pages/service/ux.html.php`, puis un fichier par section propre
4. `public/assets/styles/pages/service-ux.css` : seulement ce qui n’est pas commun
5. `public/assets/js/modules/fix-the-screen.js`, `design-rules.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Beau à voir, simple à utiliser

- classes : `h16`
- textes relevés : 28 (`textes.json`, entrée 0)
- images : `sv44.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Corrigez cet écran vous-même

- classes : `r21`
- textes relevés : 33 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `xz` : « … »
  - `button` click → `xf3` : «  »
  - `button` click → `xf0` : «  »
  - `button` click → `xf1` : «  »
  - `button` click → `xf2` : «  »
  - `button` click → `xf4` : «  »

### 3. Le même écran, de plus en plus vrai

- classes : `nx nuit fl8` ; ancre `#etapes`
- textes relevés : 106 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 4 repères `data-pas`

### 4. Changez une règle, tout suit

- classes : `d21`
- textes relevés : 30 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fc0` : «  »
  - `button` click → `fc1` : «  »
  - `button` click → `fc2` : «  »
  - `button` click → `fr0` : «  »
  - `button` click → `fr1` : «  »
  - `button` click → `fr2` : «  »
  - `button` click → `ft0` : «  »
  - `button` click → `ft1` : «  »

### 5. Compris dans vos maquettes

- classes : `c18 c19`
- textes relevés : 14 (`textes.json`, entrée 4)
- apparition (`data-v`) : `m`, `t`

### 6. Dessiné avec vous, pas pour vous

- classes : `p20 p21`
- textes relevés : 17 (`textes.json`, entrée 5)
- images : `sv45.webp`
- apparition (`data-v`) : `m`, `t`

### 7. Trois façons de commencer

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

### 9. Jouez avec le style

- classes : `u16`
- textes relevés : 21 (`textes.json`, entrée 8)
- apparition (`data-v`) : `t`

### 10. Parlons de votre design.

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 9)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Corrigez cet écran vous-même** : cinq défauts `xf0` à `xf4`, textes `AX`, compteur `xn`, « Tout corriger » puis « Recommencer ».
- **Changez une règle, tout suit** : couleur `fc0` à `fc2`, forme `fr0` à `fr2`, texte `ft0`, `ft1`. Valeurs exactes de `yk`, `ye`, `yq`, `yz`, posées en variables CSS.
- Exemple fictif : Cinéma Ondine.
- **Tarifs** : formules du service `ux`, lues dans le catalogue. Bouton vers `/contact?service=ux&offre=…`.
- **Réalisations liées** : seulement si la maquette de cette page en montre, et si l’option du dashboard est active.
- **Formulaire** : source `page`, service `ux`.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `msaut` : `.st16 u` → `msaut 5s infinite` ; `.c18 .g16` → `msaut 6s infinite`
- `gt20` : `.do21 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite`
- `zoom20` : `.pi20>img` → `zoom20 16s ease-in-out infinite alternate` ; `.ph21>img` → `zoom20 16s ease-in-out infinite alternate`
- `cy21` : `.st16.cy21 u` → `cy21 6s infinite`
- `b121` : `.ed21 .b .bo21 span` → `b121`
- `s121` : `.ed21 .se21` → `s121`
- `c121` : `.cm21` → `c121`
- `c221` : `.cm21 small` → `c221`
- `v121` : `.cu21.v` → `v121`
- `l121` : `.cu21.l` → `l121`
- `fx21` : `.fx21 li>i` → `fx21 7s infinite`
- `bt21` : `.fm21:not(.fw21):not(.q1) .bo21 span,
- `sg21` : `.q1 .sg21 .o` → `sg21 8s infinite`
- `tp21` : `.tp21` → `tp21 8s infinite`
- `bi21` : `.bi21` → `bi21 8s cubic-bezier(.2,.8,.2,1) infinite`
- `fx21b` : `.nu21 i` → `fx21b 6s infinite`
- `ht21` : `.ht21:not(.on)>b` → `ht21 2s ease-in-out infinite alternate`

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

`feat(services): ajoute la page design UI/UX`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
