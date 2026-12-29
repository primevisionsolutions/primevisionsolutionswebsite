# Prompt 06. Page d’accueil

Adresse : `/`. Branche : `feature/06-accueil`.

## Objectif

Développer l’accueil **et tout ce que les autres pages réutilisent** : en-tête, pied de page, styles communs, moteur d’animation, FAQ, formulaire de bas de page. Le soin mis ici se retrouve partout.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/02-accueil/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/_commun/commun.css` : styles communs, à répartir une seule fois
- `02-accueil/comportement.js` : `componentDidMount()`, `componentWillUnmount()` et `pas()` décrivent le moteur d’animation
- `reference/site-actuel/pages/contact.php` pour les contrôles du formulaire

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

### A. Styles communs
1. `public/assets/styles/tokens.css` (complété), `base.css`, `layout.css`, `components.css`, `motion.css` : contenu de `commun.css`, sans perte, dans le même ordre de priorité.
2. `docs/CORRESPONDANCE-CLASSES.md` : nouveau nom de chaque classe commune.

### B. Moteur d’animation
3. `public/assets/js/motion/environment.js` : animations acceptées ou non, règle de la classe `anim`.
4. `public/assets/js/motion/reveal.js`, `progress.js`, `story.js`, `visibility.js`, `page-progress.js`
5. `public/assets/js/components/header.js`, `menu.js`, `motion-toggle.js`, `accordion.js`, `form.js`
6. `public/assets/js/site.js` : charge les modules présents dans la page par `import()`.

### C. Gabarits communs
7. `src/Page/Dto/NavigationItem.php`, `src/Page/Service/Navigation.php` : menus « Services », « Essayer », « L’agence » et menu du téléphone, dans l’ordre de la maquette.
8. `templates/site/layout.html.php` : `lang`, titre, description, adresse canonique, jeton CSP, emplacement `chatbot` vide.
9. `templates/site/partials/header.html.php`, `footer.html.php`
10. `templates/site/components/` : `animated_title`, `button`, `faq`, `lead_form`, `motion_toggle`, `price`, `breadcrumb`

### D. Demandes et newsletter
11. `src/Lead/Form/PageLeadForm.php`, `src/Lead/Controller/Site/PageLeadController.php` : formulaire de bas de page, POST `/demande`, réponse JSON ou redirection sans JavaScript.
12. `src/Newsletter/Service/SubscriptionService.php`, `NewsletterMailer.php`, `src/Newsletter/Controller/Site/SubscribeController.php` : inscription depuis le pied de page. La page `/newsletter` attend sa maquette (prompt 29).

### E. Page
13. `config/content/accueil.php`
14. `public/assets/images/accueil/`
15. `src/Page/Controller/Site/HomeController.php`
16. `templates/site/pages/home/index.html.php`, puis un fichier par section
17. `public/assets/styles/pages/home.css`
18. `public/assets/js/modules/home-blades.js`, `service-explorer.js`, `project-sketch.js`, puis un module par démonstration du bloc « Prenez-le en main avant de décider »

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Votre vision prend vie sur le web

- classes : `o6`
- textes relevés : 78 (`textes.json`, entrée 0)
- images : `ia01.webp`, `ia02.webp`, `ia03.webp`, `ia04.webp`, `ia05.webp`, `mpalme.webp`, `mpampa.webp`, `mplat.webp`, `msite1.webp`, `msite2.webp`, `msite3.webp`, `mvase.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `button` click → `fige` : « … »
  - `button` click → `f_s1` : «  »
  - `button` click → `f_s2` : «  »
  - `button` click → `f_s3` : «  »
  - `button` click → `f_s4` : «  »
  - `button` click → `f_s5` : «  »

### 2. section

- classes : `w`
- textes relevés : 6 (`textes.json`, entrée 1)

### 3. Ils nous confient leurs projets

- classes : `cl9`
- textes relevés : 18 (`textes.json`, entrée 2)
- apparition (`data-v`) : `t`

### 4. De la première page à l’outil de tous les jours

- classes : `fl8`
- textes relevés : 34 (`textes.json`, entrée 3)
- images : `ia07.webp`, `ia08.webp`, `ia09.webp`, `ia10.webp`, `ia11.webp`, `sdesign.webp`, `smaint.webp`, `ssite.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `y0` : « Site web »
  - `button` click → `y1` : « Boutique en ligne »
  - `button` click → `y2` : « Application sur mesure »
  - `button` click → `y3` : « Application mobile »
  - `button` click → `y4` : « Chatbot et automatisation »
  - `button` click → `y5` : « Analyse de données »
  - `button` click → `y6` : « Design UI et UX »
  - `button` click → `y7` : « Maintenance »

### 5. D’une simple recherche à votre prochain client

- classes : `nx nuit fl8`
- textes relevés : 28 (`textes.json`, entrée 4)
- images : `ia14.webp`, `ia15.webp`, `ia16.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran ; `ouvre`, ouverture du bloc à son entrée dans l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 3 repères `data-pas`

### 6. Des écrans qui donnent envie d’entrer

- classes : `aucune`
- textes relevés : 39 (`textes.json`, entrée 5)
- images : `boutique.webp`, `cabinet.webp`, `garage.webp`, `resto.webp`
- défilement (`data-p`) : `rail`, progression à l’intérieur d’une section haute dont le contenu reste collé
- apparition (`data-v`) : `t`

### 7. Prenez-le en main avant de décider

- classes : `aucune`
- textes relevés : 25 (`textes.json`, entrée 6)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- interactions :
  - `select` change → `c1` : «  »
  - `select` change → `c2` : «  »
  - `select` change → `c3` : «  »

### 8. Derrière chaque projet, des gens à qui parler

- classes : `sg`
- textes relevés : 4 (`textes.json`, entrée 7)
- images : `equipe.webp`
- défilement (`data-p`) : `rail`, progression à l’intérieur d’une section haute dont le contenu reste collé

### 9. Une agence web pour les TPE et les PME, à Paris et en ligne

- classes : `c10`
- textes relevés : 16 (`textes.json`, entrée 8)
- images : `accueil.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `m`, `t`

### 10. Vous savez où en est votre projet

- classes : `nx nuit fl8`
- textes relevés : 14 (`textes.json`, entrée 9)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran ; `ouvre`, ouverture du bloc à son entrée dans l’écran
- apparition (`data-v`) : `t`

### 11. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 17 (`textes.json`, entrée 10)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 12. Racontez-nous votre projet

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 11)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Ouverture** : cinq panneaux, avance automatique à la fin de l’animation `file11`. Un clic choisit le panneau et arrête l’avance. États `op_`, `on_`, `cl_`.
- **Huit savoir-faire** : une fiche ouverte à la fois, avance automatique par `file13`. En dessous de 901 px, la fiche ouverte est ramenée à l’écran.
- **Parcours du visiteur** : section haute à contenu collé, trois étapes `data-pas`. `clip-path` et `scale` de `cp0..2` et `sc0..2`.
- **Prenez-le en main** : constantes `P`, `M`, `B` (phrase à choix), `JO`, `HR`, `PRIS` (rendez-vous), `CO`, `ST`, `SB` (commandes), `QS` (atelier). Rien n’est envoyé.
- **Questions** : constante `FQ`, une réponse ouverte à la fois.
- **Audit** : le champ d’adresse conduit à `/audit-gratuit?url=…`.
- **Logos clients** : masqué tant que `client_logo` est vide. Le texte « Emplacements prévus pour les logos… » et les « Logo client 1 à 8 » ne sont jamais publiés.
- **Bloc des écrans** : la phrase « Quatre concepts imaginés pour cette maquette… » est un commentaire de maquette. Voir P7 dans `QUESTIONS.md`.
- **Pied de page** : phrase sur Unsplash retirée (P3).

## Animations

Animations communes, déjà en place après l’étape B : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `vient` : `.fe10 li` → `vient .5s cubic-bezier(.2,.8,.2,1) backwards` ; `.on>.sc10` → `vient .5s cubic-bezier(.2,.8,.2,1)`
- `pose` : `.not` → `pose .6s cubic-bezier(.2,.8,.2,1)` ; `.nx .not` → `pose .6s cubic-bezier(.2,.8,.2,1),nage12 3.4s .6s ease-in-out infinite alternate`
- `monte10` : `.on>.sc10 .pd10` → `monte10 .8s cubic-bezier(.2,.8,.2,1) .4s backwards`
- `file11` : `.on>.bar11::after` → `file11 5s linear infinite`
- `onde11` : `.o6 .bf.am` → `onde11 3.4s ease-out infinite`
- `file12` : `.mq11 .rg9` → `file12 44s linear infinite`
- `pique11` : `.mq11 li::before` → `pique11 5s cubic-bezier(.65,0,.15,1) infinite`
- `tour11` : `.fe10::before` → `tour11 10s cubic-bezier(.65,0,.15,1) infinite`
- `fleche11` : `.b10 .ph select` → `fleche11 2.6s ease-in-out infinite`
- `relais11` : `.e7 li p+p::before` → `relais11 6s calc(var(--i)*.7s) infinite` ; `.fe10 li::before` → `relais11 6s infinite`
- `file13` : `.a10>.on>button::after` → `file13 6s linear infinite`
- `file14` : `.b10:not(.pris) .ph` → `file14 4.2s linear infinite`
- `tape12` : `.nx .not span+span` → `tape12 2.8s 1s ease-in-out infinite` ; `.pj .ec .c` → `tape12 3.2s ease-in-out infinite`
- `tire12` : `.la .sl:not(.on) .v` → `tire12 4s ease-in-out infinite`
- `relais12` : `.ou7 a,
- `plane12` : `.pj .ec` → `plane12 6s ease-in-out infinite alternate`
- `vague12` : `.lo8 .le` → `vague12 6s calc(var(--n)*70ms) ease-in-out infinite`
- `tangue12` : `.c10 h2 .iv` → `tangue12 5s ease-in-out infinite alternate!important`
- `marche12` : `.e7 li` → `marche12 6s calc(var(--i)*.7s) ease-in-out infinite`
- `zoom09` : `.a10>li:nth-child(4) .ph11 img` → `zoom09`
- `mbat` : `.on~.mk15 .mb` → `mbat 5s ease-in-out infinite` ; `.on~.mp15 .mv` → `mbat 5s ease-in-out infinite`
- `mavant` : `.on~.mk15 .mb span:first-child,
- `mapres` : `.on~.mk15 .mb span,
- `msaut` : `.on~.mk15 .mc i` → `msaut 5s infinite` ; `.on~.ms15 .m15po .gt` → `msaut 5s infinite`
- `mcur` : `.on~.mp15 .cu` → `mcur 5s cubic-bezier(.5,0,.2,1) infinite`
- `mdef` : `.on~.ms15 .m15ed` → `mdef 5s cubic-bezier(.6,0,.3,1) infinite`
- `mpop` : `.on~.ms15 .m15po` → `mpop 5s cubic-bezier(.2,1.2,.3,1) infinite`
- `as15a` : `,
- `as15u` : `.sl:nth-child(4).on~.as15 .a1 u` → `as15u`
- `as15s` : `.sl:nth-child(4).on~.as15 .a1 s` → `as15s`
- `as15b` : `.sl:nth-child(4).on~.as15 .q2` → `as15b`
- `as15d` : `.sl:nth-child(4).on~.as15 .a2` → `as15d`
- `as15p` : `.sl:nth-child(4).on~.as15 .a1 s i` → `as15p .7s ease-in-out infinite alternate`
- `ui15b` : `.sl:nth-child(5).on~.ui15 :is(.ui15b,.ui15k,.ui15v,.c1,.c2,.c3)` → `ui15b 5s infinite`
- `ui15k` : `.sl:nth-child(5).on~.ui15 .ui15k` → `ui15k`
- `ui15v` : `.sl:nth-child(5).on~.ui15 .ui15v` → `ui15v`
- `ui15x` : `.sl:nth-child(5).on~.ui15 .c1` → `ui15x`
- `ui15y` : `.sl:nth-child(5).on~.ui15 .c2` → `ui15y`
- `ui15z` : `.sl:nth-child(5).on~.ui15 .c3` → `ui15z`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `Organization` avec l’adresse et les réseaux des réglages, `FAQPage`.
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

`feat(accueil): ajoute la page d’accueil et les éléments communs du site`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
