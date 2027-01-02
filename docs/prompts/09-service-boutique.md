# Prompt 09. Service : boutique en ligne

Adresse : `/creation-boutique-en-ligne`. Branche : `feature/09-service-boutique`.

## Objectif

Développer la page Boutique en ligne avec le modèle commun.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/05-service-boutique/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/12-tarifs/textes.json` : les formules sont les mêmes
- les gabarits et styles créés au prompt 08 : réutilise-les, ne les recopie pas

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/service-shop.php`
2. `public/assets/images/services/shop/`
3. `templates/site/pages/service/shop.html.php`, puis un fichier par section propre
4. `public/assets/styles/pages/service-shop.css` : seulement ce qui n’est pas commun
5. `public/assets/js/modules/shop-tabs.js`, `plan-picker.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Vendez aussi quand le rideau est baissé

- classes : `h16`
- textes relevés : 42 (`textes.json`, entrée 0)
- images : `sv36.webp`, `sv37.webp`, `sv38a.webp`, `sv38b.webp`, `sv38c.webp`, `sv38d.webp`, `sv38e.webp`, `sv38f.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Suivez une commande, du clic au colis

- classes : `nx nuit fl8` ; ancre `#parcours`
- textes relevés : 94 (`textes.json`, entrée 1)
- images : `sv38a.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 4 repères `data-pas`

### 3. Vous tenez la boutique, pas l’ordinateur

- classes : `e18`
- textes relevés : 44 (`textes.json`, entrée 2)
- images : `sv38b.webp`
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `y0` : « Commandes »
  - `button` click → `y1` : « Stock »
  - `button` click → `y2` : « Promotions »
  - `button` click → `y3` : « Factures »

### 4. Prête à vendre dès le premier jour

- classes : `c18`
- textes relevés : 14 (`textes.json`, entrée 3)
- apparition (`data-v`) : `m`, `t`

### 5. De votre stock à la première vente

- classes : `q17 q18`
- textes relevés : 9 (`textes.json`, entrée 4)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `m`, `t`

### 6. Trois tailles de boutique

- classes : `t16` ; ancre `#tarifs`
- textes relevés : 26 (`textes.json`, entrée 5)
- apparition (`data-v`) : `m`, `t`

### 7. Livrée clés en main, suivie chaque mois

- classes : `m18` ; ancre `#suivi`
- textes relevés : 34 (`textes.json`, entrée 6)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fb0` : « Essentiel La boutique reste sûre 49&nbsp;€ »
  - `button` click → `fb1` : « Équilibre Elle change avec vos saisons 99&nbsp;€ »
  - `button` click → `fb2` : « Premium Nous passons en priorité 199&nbsp;€ »

### 8. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 13 (`textes.json`, entrée 7)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 9. Essayez avant de décider

- classes : `u16`
- textes relevés : 20 (`textes.json`, entrée 8)
- apparition (`data-v`) : `t`

### 10. Parlons de votre boutique.

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 9)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Suivez une commande** : récit par étapes.
- **Vous tenez la boutique** : quatre onglets `y0` à `y3` (Commandes, Stock, Promotions, Factures).
- **Livrée clés en main** : trois forfaits `fb0` à `fb2`, « Équilibre » ouvert au départ (`fm: 1`). Prix du service `maint`.
- Ne parle jamais de commission.
- **Tarifs** : formules du service `shop`, lues dans le catalogue. Bouton vers `/contact?service=shop&offre=…`.
- **Réalisations liées** : seulement si la maquette de cette page en montre, et si l’option du dashboard est active.
- **Formulaire** : source `page`, service `shop`.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `file13` : `.on18 .on button::after` → `file13 8s linear infinite`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `mbat` : `.qt18 em` → `mbat 4.5s ease-in-out infinite`
- `mavant` : `.ds3 em:first-child` → `mavant`
- `mapres` : `.ds3 em` → `mapres 5s infinite`
- `msaut` : `.st16 u` → `msaut 5s infinite` ; `.po17 ol .g16` → `msaut 5s infinite`
- `mel16` : `.ch18 p+p` → `mel16 6s infinite`
- `pop17` : `.to18` → `pop17 9s infinite`
- `bou18` : `.te18 .b18` → `bou18 20s ease-in-out infinite`
- `coc18` : `.ck18 i` → `coc18 6s infinite`
- `gli18` : `.st16.si18 u::after` → `gli18 6s ease-in-out infinite`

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

`feat(services): ajoute la page boutique en ligne`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
