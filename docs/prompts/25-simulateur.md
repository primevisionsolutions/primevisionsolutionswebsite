# Prompt 25. Page Simulateur de budget

Adresse : `/simulateur`. Branche : `feature/25-simulateur`.

## Objectif

Composer un projet et voir son prix en direct.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/21-simulateur/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `docs/05-REGLES-METIER.md`, « Estimation : `/simulateur` »
- `reference/site-actuel/pages/simulateur-lead.php`, `simulateur-pdf.php`, `src/Cms/pdf-quote.php`

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/simulateur.php` : textes **et** nombres, une liste par service, options, exemples
2. `public/assets/images/simulateur/`
3. `src/Estimate/Dto/EstimateInput.php`, `EstimateLine.php`, `EstimateResult.php`
4. `src/Estimate/Service/EstimateSettings.php`, `EstimateCalculator.php`
5. `src/Estimate/Service/EstimatePdf.php`, `templates/pdf/estimate.html.php`
6. `src/Estimate/Controller/Site/EstimatePageController.php`, `EstimateLeadController.php`, `EstimatePdfController.php`
7. `templates/site/pages/estimate/index.html.php`, puis un fichier par section
8. `public/assets/styles/pages/estimate.css`
9. `public/assets/js/modules/estimate-calculator.js` : calcul pur, sans accès à la page
10. `public/assets/js/modules/estimate.js` : affichage

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Composez, le prix suit

- classes : `ou26`
- textes relevés : 178 (`textes.json`, entrée 0)
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `n6g0` : « Site vitrine »
  - `button` click → `n6g1` : « Boutique »
  - `button` click → `n6g2` : « Application »
  - `button` click → `n6g3` : « Mobile »
  - `button` click → `n6g4` : « Données »
  - `button` click → `n6g5` : « Assistant IA »
  - `button` click → `n6g6` : « Design »
  - `button` click → `n6f2` : « Référencement avancé + 450 € menuisier à Lyon Menuiserie Ver »
  - `button` click → `n6f1` : « Plusieurs langues + 390 € FR EN IT »
  - `button` click → `n6f3` : « Textes rédigés avec vous + 350 € Pourquoi le chêne ? Il viei »
  - `button` click → `n6f0` : « Paiement en ligne + 550 € Acompte de 30 % 540 € sur 1 800 €  »
  - `button` click → `n6f5` : « Lien avec vos outils + 590 € Nouvelle demande Claire Aubry,  »
  - `button` click → `n6f4` : « Assistant IA + 790 € Posez-vous aussi des parquets ? Oui, da »
  - `button` click → `n6f8` : « Notifications ciblées + 590 € Votre cours commence Yoga doux »
  - `button` click → `n6f7` : « Mode hors connexion + 790 € Hors connexion Vos réservations  »
  - `button` click → `n6f6` : « Deux applications natives + 2 600 € Deux applications Une po »
  - `button` click → `n6f9` : « Historique centralisé + 1 190 € Cinq ans d’historique Vos an »
  - `button` click → `n6f10` : « Modèle de prévision + 1 590 € Avril : environ 51 000 € Prévi »
  - `button` click → `n6f11` : « Alertes en direct + 650 € Stock bas Carnets A5, reste 12 Ale »
  - `input` input → `n6tf` : «  »
  - `button` click → `x.f` : « … »
  - `button` click → `n6pm` : « − »
  - `button` click → `n6pp` : « + »
  - `button` click → `n6hf0` : « HT »
  - `button` click → `n6hf1` : « TTC »
  - `button` click → `n6pd` : « Télécharger en PDF »
  - `button` click → `n6z` : « Recommencer »
  - `button` click → `n6uf` : « Aller plus vite, +&nbsp;15&nbsp;% »
  - `button` click → `n6mf0` : « 0&nbsp;€ Sans forfait »
  - `button` click → `n6mf1` : « 49&nbsp;€ Essentiel »
  - `button` click → `n6mf2` : « 99&nbsp;€ Équilibre »
  - `button` click → `n6mf3` : « 199&nbsp;€ Premium »
  - `button` click → `fige` : « … »

### 2. Partez d’un exemple

- classes : `x26`
- textes relevés : 6 (`textes.json`, entrée 1)
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `n6xf0` : « Un artisan qui veut être trouvé Site de 6 pages, référenceme »
  - `button` click → `n6xf1` : « Une marque qui se lance en ligne Boutique de 50 produits, av »
  - `button` click → `n6xf2` : « Une équipe qui quitte ses tableurs Premier module, relié aux »
  - `button` click → `n6xf3` : « Un cabinet débordé au téléphone Assistant qui note les rende »

### 3. De l’estimation au prix ferme

- classes : `h25 h26`
- textes relevés : 9 (`textes.json`, entrée 2)
- images : `sv54.webp`
- apparition (`data-v`) : `m`, `t`

### 4. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 11 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 5. Une application mobile ?

- classes : `u16 u26`
- textes relevés : 6 (`textes.json`, entrée 4)

### 6. Recevez votre vrai devis.

- classes : `aucune` ; ancre `#devis`
- textes relevés : 14 (`textes.json`, entrée 5)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre sélection … Votre nom Votre e-mail Entreprise »

## Comportement et données

- Sept services dans l’ordre de `CT` : web, shop, app, mobile, data, ai, ux. Départ : site vitrine, deuxième palier, 5 pages.
- Champs : service, palier, pages ou écrans, options, forfait mensuel `MT6`, créneau prioritaire, affichage HT ou TTC.
- Changer de service remet le palier et le nombre par défaut. Changer de palier remet le nombre inclus. Une option qui ne concerne pas le service est masquée et ignorée.
- Plan du projet, calendrier en semaines, détail ligne par ligne, exemples `XT` : reprends chaque affichage.
- `/simulateur?service=shop` choisit le service au départ.
- « Télécharger le PDF » : `/simulateur-pdf`. La maquette ne montre pas le PDF : demande sa mise en page.
- L’envoi contient les choix, jamais un prix calculé par le navigateur.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `zoom20` : `.ph23>img` → `zoom20 16s ease-in-out infinite alternate`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `pu25` : `.gh26 i` → `pu25 3.4s ease-in-out infinite` ; `.sv26 .d6on::before,
- `pg26` : `.pg26 li` → `pg26 .45s cubic-bezier(.2,.8,.2,1)`
- `li26` : `.li26 li` → `li26 .5s cubic-bezier(.2,.8,.2,1)`
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`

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

`feat(simulateur): ajoute le simulateur de budget`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
