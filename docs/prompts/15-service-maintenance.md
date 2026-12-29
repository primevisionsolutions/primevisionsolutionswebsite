# Prompt 15. Service : maintenance

Adresse : `/maintenance-site-web`. Branche : `feature/15-service-maintenance`.

## Objectif

Développer la page Maintenance avec le modèle commun.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/11-service-maintenance/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `reference/maquettes/12-tarifs/textes.json` : les formules sont les mêmes
- les gabarits et styles créés au prompt 08 : réutilise-les, ne les recopie pas

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/service-maint.php`
2. `public/assets/images/services/maint/`
3. `templates/site/pages/service/maint.html.php`, puis un fichier par section propre
4. `public/assets/styles/pages/service-maint.css` : seulement ce qui n’est pas commun
5. `public/assets/js/modules/find-the-faults.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Votre site, toujours en forme

- classes : `h16`
- textes relevés : 17 (`textes.json`, entrée 0)
- images : `sv50.webp`
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `fige` : « … »

### 2. Trois pannes. Trouvez-les

- classes : `r24`
- textes relevés : 17 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `m4f0` : « Non sécurisé Connexion sécurisée »
  - `button` click → `m4f1` : « Prendre rendez-vous Ce module ne répond plus. Prendre rendez »
  - `button` click → `m4f2` : « Poser une question Bonjour, je cherche un comptable… Le mess »
  - `button` click → `m4z` : « Tout remettre en panne »

### 3. Un mois sans y penser

- classes : `nx nuit fl8` ; ancre `#methode`
- textes relevés : 84 (`textes.json`, entrée 2)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- récit par étapes : 4 repères `data-pas`

### 4. Deux heures, c’est déjà beaucoup

- classes : `u24`
- textes relevés : 44 (`textes.json`, entrée 3)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`

### 5. Trois forfaits, sans engagement

- classes : `t16 t24` ; ancre `#tarifs`
- textes relevés : 25 (`textes.json`, entrée 4)
- apparition (`data-v`) : `m`, `t`

### 6. Compris dans le suivi

- classes : `c18 c19`
- textes relevés : 14 (`textes.json`, entrée 5)
- apparition (`data-v`) : `m`, `t`

### 7. Même un site fait ailleurs

- classes : `p20 p21`
- textes relevés : 17 (`textes.json`, entrée 6)
- images : `sv51.webp`
- apparition (`data-v`) : `m`, `t`

### 8. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 13 (`textes.json`, entrée 7)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 9. Où en est votre site ?

- classes : `u16`
- textes relevés : 21 (`textes.json`, entrée 8)
- apparition (`data-v`) : `t`

### 10. Parlons de votre suivi.

- classes : `aucune`
- textes relevés : 10 (`textes.json`, entrée 9)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Votre nom Votre e-mail Votre projet J’accepte que mes inform »

## Comportement et données

- **Trois pannes. Trouvez-les** : `m4f0` à `m4f2`, textes `MT` et `ML`, compteur, « Tout remettre en panne ».
- **Un mois sans y penser** : récit par étapes.
- **Deux heures, c’est déjà beaucoup** : bloc animé, sans clic.
- Forfaits : 49, 99 et 199 € HT par mois, sans durée minimale. Jamais de commission.
- **Tarifs** : formules du service `maint`, lues dans le catalogue. Bouton vers `/contact?service=maint&offre=…`.
- **Réalisations liées** : seulement si la maquette de cette page en montre, et si l’option du dashboard est active.
- **Formulaire** : source `page`, service `maint`.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `msaut` : `.st16 u` → `msaut 5s infinite` ; `.c18 .g16` → `msaut 6s infinite`
- `gt20` : `.do21 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite` ; `.rg23 li>i` → `gt20 7s cubic-bezier(.2,1.4,.4,1) infinite`
- `zoom20` : `.pi20>img` → `zoom20 16s ease-in-out infinite alternate` ; `.ph23>img` → `zoom20 16s ease-in-out infinite alternate`
- `ml23` : `.sb23 em i` → `ml23 7s cubic-bezier(.2,.8,.2,1) calc(var(--i,0)*.15s) infinite` ; `.jg24 u` → `ml23 7s cubic-bezier(.2,.8,.2,1) infinite`
- `mp23` : `.en24 .g16` → `mp23 1.4s ease-in-out infinite alternate` ; `.ba24 .g16` → `mp23 1.4s ease-in-out infinite alternate`
- `mo24` : `.on24 i` → `mo24 3.2s ease-in-out calc(var(--i)*.08s) infinite`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `mk24` : `.d4ok .ok24` → `mk24 .5s cubic-bezier(.2,1.4,.4,1) both`
- `s124` : `.sw24 i` → `s124 8s ease-in-out infinite`
- `s224` : `.sw24 i:last-child` → `s224`
- `df24` : `.df24` → `df24 18s cubic-bezier(.6,0,.3,1) infinite`
- `ty24` : `.ty24` → `ty24 7s steps(16) infinite`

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

`feat(services): ajoute la page maintenance`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
