# Prompt 26. Page Simulateur mobile

Adresse : `/simulateur-mobile`. Branche : `feature/26-simulateur-mobile`.

## Objectif

Imaginer une application et la voir sur deux téléphones.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/22-simulateur-mobile/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `docs/05-REGLES-METIER.md`, « Estimation : `/simulateur-mobile` »
- `reference/site-actuel/pages/atelier-lead.php`

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/simulateur-mobile.php` : textes, fonctions et montants, exemples
2. `public/assets/images/simulateur-mobile/`
3. `src/Estimate/Dto/MobileEstimateInput.php`, `src/Estimate/Service/MobileEstimateCalculator.php`
4. `src/Estimate/Dto/WorkshopLeadInput.php`, `src/Estimate/Service/WorkshopLeadHandler.php`, `src/Estimate/Contract/WorkshopSourceInterface.php`
5. `src/Estimate/Controller/Site/MobileEstimatePageController.php`, `WorkshopLeadController.php` pour `/atelier-lead`
6. `templates/site/pages/mobile-estimate/index.html.php`, puis un fichier par section
7. `public/assets/styles/pages/mobile-estimate.css`
8. `public/assets/js/modules/mobile-estimate-calculator.js`, `mobile-estimate.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Votre application prend forme

- classes : `ou27 nuit`
- textes relevés : 141 (`textes.json`, entrée 0)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `n7g0` : « Réservation »
  - `button` click → `n7g1` : « Terrain »
  - `button` click → `n7g2` : « Boutique »
  - `button` click → `n7g3` : « Abonnement »
  - `button` click → `n7ha` : « Une idée au hasard »
  - `button` click → `n7f0` : « Comptes et Face ID + 600 € Bonjour Claire Connexion par Face »
  - `button` click → `n7f1` : « Notifications ciblées + 450 € À 18 h, il reste une place Env »
  - `button` click → `n7f2` : « Mode hors connexion + 1 100 € Aucun réseau Tout reste lisibl »
  - `button` click → `n7f3` : « Photo, scan et signature + 750 € Bon de livraison scanné Sig »
  - `input` input → `n7ni` : «  »
  - `button` click → `n7t0` : « iPhone »
  - `button` click → `n7t1` : « Android »
  - `button` click → `n7l0` : «  »
  - `button` click → `n7l1` : «  »
  - `button` click → `n7l2` : «  »
  - `button` click → `n7l3` : «  »
  - `button` click → `n7l4` : «  »
  - `button` click → `n7sf` : « Mode sombre »
  - `button` click → `n7f4` : « Carte et itinéraires + 850 € À 1,2 km 15 minutes à pied, y a »
  - `button` click → `n7f5` : « Paiement mobile + 1 200 € 48 € Apple Pay, Google Pay ou cart »
  - `button` click → `n7f6` : « Messagerie ou assistant + 1 150 € Je peux décaler à jeudi&nb »
  - `button` click → `n7f7` : « Back-office et outils reliés + 1 400 € Votre écran de gestio »
  - `button` click → `n7pt` : « Tester une notification »
  - `button` click → `fige` : « … »
  - `input` input → `n7tf` : «  »
  - `button` click → `n7jf0` : « 5 à 8 écrans »
  - `button` click → `n7jf1` : « 10 à 18 écrans »
  - `button` click → `n7jf2` : « 20 écrans et plus »
  - `button` click → `n7nf` : « Une application native par téléphone »
  - `button` click → `n7pf` : « Publier sur l’App Store et Google Play, +&nbsp;450&nbsp;€ »
  - `button` click → `n7hf0` : « HT »
  - `button` click → `n7hf1` : « TTC »
  - `button` click → `n7z` : « Recommencer »

### 2. Une base ou deux ?

- classes : `cm27`
- textes relevés : 14 (`textes.json`, entrée 1)
- apparition (`data-v`) : `t`

### 3. Essayée avant d’être codée

- classes : `h25 h26 h27`
- textes relevés : 9 (`textes.json`, entrée 2)
- images : `sv55.webp`
- apparition (`data-v`) : `m`, `t`

### 4. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 11 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 5. Un site, une boutique, un assistant ?

- classes : `u16 u26`
- textes relevés : 6 (`textes.json`, entrée 4)

### 6. Recevez votre vrai devis.

- classes : `aucune` ; ancre `#devis`
- textes relevés : 14 (`textes.json`, entrée 5)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre application … Votre nom Votre e-mail Entrepri »

## Comportement et données

- Constantes `M7` (huit fonctions), `Y7` (quatre exemples), `K7` (couleurs), `N7` (notifications), `B7` (paliers), `ID` (idées au hasard).
- Départ : fonctions `131`, soit les deux premières et la dernière ; deux systèmes ; publication comprise ; premier palier.
- Au moins un système reste choisi : couper le dernier active l’autre. Le natif impose les deux.
- Notification d’essai : 4,2 secondes, et active la fonction correspondante.
- Nom de l’application : saisi par le visiteur, affiché comme texte, 40 caractères au plus.
- Texte marine sur la couleur ambre, blanc sur les autres. Thème sombre `n7s`.
- Un choix d’exemple change les écrans : reprends chaque écran dessiné.
- Envoi à `/atelier-lead`, source `mobile_sim`. Le serveur recalcule.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `zoom20` : `.ph23>img` → `zoom20 16s ease-in-out infinite alternate`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `pu25` : `.gh26 i` → `pu25 3.4s ease-in-out infinite` ; `.sv26 .d6on::before,
- `mi26` : `.d6mi` → `mi26 2.4s ease-in-out infinite alternate`
- `rc27` : `.rc27 span` → `rc27 .5s cubic-bezier(.2,.8,.2,1)`
- `fo27` : `.ip27:not(.d7of)` → `fo27 8s ease-in-out infinite alternate` ; `.an27:not(.d7of)` → `fo27 7s ease-in-out -3s infinite alternate-reverse`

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

`feat(simulateur): ajoute le simulateur mobile`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
