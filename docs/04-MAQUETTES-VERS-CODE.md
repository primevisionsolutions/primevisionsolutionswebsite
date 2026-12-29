# 4. Passer de la maquette au code

Objectif : un rendu et des animations **identiques à la maquette**.

## Dossier de référence

`reference/` est en lecture seule et hors Git.

| Fichier de `reference/maquettes/<page>/` | Usage |
|---|---|
| `FICHE.md` | Résumé : sections, images, interactions, animations, points de rupture |
| `structure.html` | Balisage exact, avec ses attributs d’accessibilité |
| `propre.css` | Styles propres à la page |
| `styles.css` | Tous les styles de la page, communs compris |
| `comportement.js` | Données et logique des blocs interactifs |
| `textes.json` | Textes affichés au départ |
| `captures/` | Rendu à 1 440 px et à 390 px de large |
| `page.html` | Maquette à ouvrir dans un navigateur, à consulter seulement |

`reference/maquettes/_commun/commun.css` contient les styles communs aux 29 maquettes publiques. `_blob/` contient les images. `support.js` sert à afficher les maquettes : il n’est **jamais** copié ni imité.

**Ordre d’autorité** si deux sources diffèrent : 1. `structure.html` et `styles.css` ; 2. captures ; 3. `FICHE.md`. Une contradiction qui change le rendu est une question à poser.

## Syntaxe des maquettes

| Dans la maquette | Dans le site |
|---|---|
| `{{ nom }}` | Valeur affichée par `$v->`, ou texte mis à jour par le module JavaScript |
| `<sc-for list="{{ x }}" as="y">` | `<?php foreach ($x as $y): ?>` |
| `<sc-if value="{{ x }}">` | `<?php if ($x): ?>` si l’état vient du serveur, attribut `hidden` si le visiteur le change |
| `onClick="{{ f }}"` | Écouteur dans le module JavaScript, repéré par `data-action` |
| `ref="{{ x }}"` | `data-ref` |
| `this.state` et `renderVals()` | État interne du module et fonction de mise à jour |

`comportement.js` est cumulatif : il contient aussi la logique d’autres pages. Seules les valeurs réellement présentes dans le `structure.html` de la page sont reprises.

## Balisage

- Même ordre, mêmes balises, mêmes attributs `aria-*`, mêmes ancres.
- Les classes courtes (`h16`, `d6on`) deviennent des noms lisibles : `service-hero`, `is-active`. Un commentaire en tête du fichier CSS donne la correspondance.
- Une classe commune garde le même nouveau nom sur toutes les pages. La liste est tenue dans `docs/CORRESPONDANCE-CLASSES.md`.
- Aucun attribut `style` dans les gabarits. Chaque style en ligne devient une règle CSS avec **les mêmes valeurs**.
- Une valeur calculée passe par une variable CSS, posée par `element.style.setProperty()`.
- Les titres découpés mot par mot sont produits par un composant unique à partir du texte modifiable.
- Les liens `/…` sont créés par `$v->path()`.

## Styles

- Valeurs copiées telles quelles : tailles, marges, rayons, ombres, couleurs, durées, courbes.
- Mêmes points de rupture. Aucun arrondi « pour simplifier ».
- Ordre de chargement : `tokens`, `base`, `layout`, `components`, `motion`, puis la page.
- `commun.css` est réparti une seule fois, pendant le prompt 06. Une page ne redéfinit pas un style commun.
- Couleurs de la charte en variables :

| Variable | Valeur |
|---|---|
| `--marine` | `#061230` |
| `--ambre` | `#F7931E` |
| `--ambre-clair` | `#FFA62B` |
| `--bleu` | `#2F56A6` |
| `--ardoise` | `#465069` |
| `--brume` | `#E8EDF7` |

- Texte posé sur l’ambre : toujours marine. Forme de goutte : `50% 50% 50% 0`.

## Animations

Le moteur commun est écrit une fois, au prompt 06, d’après `componentDidMount()` et `pas()` de `02-accueil/comportement.js`.

| Attribut | Rôle | Module |
|---|---|---|
| `data-v` | Apparition à l’entrée dans l’écran, marge basse de −12 %, une seule fois | `motion/reveal.js` |
| `data-p` | Variable `--p` de 0 à 1 selon le défilement, lissée d’un facteur 0,2 | `motion/progress.js` |
| `data-pas` | Étape active d’un récit, à mi-hauteur de l’écran, au-delà de 900 px | `motion/story.js` |
| Classe `hors` | Animation suspendue hors de l’écran, marge de 120 px | `motion/visibility.js` |
| Classe `fige` | Bouton « Mettre en pause » | `components/motion-toggle.js` |
| Classe `cache` | En-tête masqué en descendant, visible en remontant | `components/header.js` |

- Chaque `@keyframes` cité dans la fiche de la page est repris : durée, courbe, délai, répétition.
- La classe `anim` n’est posée que si le visiteur accepte les animations, comme dans la maquette.
- Sans JavaScript, tout le contenu reste visible.
- Aucune bibliothèque d’animation.

## Images

- Images des maquettes : copie de `_blob/` vers `public/assets/images/<page>/`, avec un nom explicite.
- `width` et `height` toujours présents. Image d’ouverture en `eager` et `fetchpriority="high"`, les autres en `lazy`.
- Aucune image créée, téléchargée ou remplacée. Une image manquante est une question à poser.

## Interactions

- Un bloc interactif, un module dans `public/assets/js/modules/`, chargé seulement si la page le contient (`data-module="…"`).
- Les textes viennent de `$v->txt_json()`. Aucun texte français dans un fichier JavaScript.
- Utilisable au clavier. Les états `aria-expanded`, `aria-pressed`, `aria-current` et les zones `role="status"` suivent la maquette.
- Les noms, chiffres et entreprises des démonstrations sont fictifs. Ils restent présentés comme des exemples.
