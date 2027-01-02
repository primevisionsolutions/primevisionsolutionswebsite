# Identité graphique Prime Vision Solutions

Version 27F. La présentation complète est dans `Identite-graphique-Prime-Vision-Solutions.pdf`.

## Logo

- Nom écrit en minuscules : « primevision » sur la première ligne, « solutions » en plus petit dessous, aligné à droite.
- Lettres rondes et régulières, dessinées sur mesure. Aucune police n'est nécessaire.
- Une goutte ambre se pose sur le « i » de « prime ». Les autres « i » gardent un point rond, de la couleur des lettres.
- Le point final est aussi une goutte ambre, détachée du mot. Une variante à point rond existe (`variante-point-rond-*`).

| Fichier (`logo/svg`, `logo/png`) | Usage |
|---|---|
| `logo-couleur` | Version principale, sur fond clair |
| `logo-fond` | Version inversée, sur bleu marine |
| `logo-mono-couleur`, `logo-mono-fond` | Une seule couleur : bleu marine ou blanc |
| `icone-goutte` | Icône d'onglet du site : le « p » dans la goutte |
| `icone-nuit`, `icone-carree-nuit`, `icone-blanche` | Application, photo de profil |
| `symbole`, `symbole-blanc` | Le « p » et sa goutte, sans fond |
| `goutte` | La goutte seule |

### Règles

- Zone de protection : la hauteur du « o » de « primevision » sur les quatre côtés.
- Taille minimale : 140 px ou 30 mm de large. En dessous, utiliser l'icône.
- Ne pas étirer, incliner, changer les couleurs, ni poser le logo sur un fond trop proche.

## Couleurs

| Nom | Hex | RVB | CMJN (calculé) | Rôle |
|---|---|---|---|---|
| Bleu marine | `#061230` | 6 18 48 | 87 63 0 81 | Lettres, titres, grands fonds |
| Ambre | `#F7931E` | 247 147 30 | 0 40 88 3 | Goutte, boutons, accents |
| Ambre clair | `#FFA62B` | 255 166 43 | 0 35 83 0 | L'ambre sur fond bleu marine |
| Bleu moyen | `#2F56A6` | 47 86 166 | 72 48 0 35 | Liens, graphiques |
| Ardoise | `#465069` | 70 80 105 | 33 24 0 59 | Texte courant |
| Brume | `#E8EDF7` | 232 237 247 | 6 4 0 3 | Fonds de section |
| Crème | `#FFEFD9` | 255 239 217 | 0 6 15 0 | Encadrés, survols |

- Proportions : environ 60 % de blanc et de tons clairs, 30 % de bleu marine, 10 % d'ambre.
- Texte sur ambre : toujours en bleu marine. Jamais de texte ambre sur blanc.
- Valeurs CMJN à valider par une épreuve chez l'imprimeur.

## Typographies

- **Outfit** (Google Fonts) : titres et chiffres clés en 600, sous-titres et boutons en 500.
- **Public Sans** (Google Fonts) : textes en 400, mises en valeur en 600.

| Niveau | Police | Taille / interligne (px) |
|---|---|---|
| Grand titre | Outfit 600 | 56 / 60 |
| Titre | Outfit 600 | 40 / 44 |
| Sous-titre | Outfit 500 | 24 / 32 |
| Texte | Public Sans 400 | 18 / 28 |
| Légende | Public Sans 400 | 14 / 20 |

## La goutte

Un cercle avec un seul angle droit, en bas à gauche. Elle sert de puce, de cadre (photos, cartes, boutons) et de motif en quatre orientations sur fond bleu marine.

```css
:root {
  --marine: #061230;
  --ambre: #F7931E;
  --ambre-clair: #FFA62B;
  --bleu-moyen: #2F56A6;
  --ardoise: #465069;
  --brume: #E8EDF7;
  --creme: #FFEFD9;
}
.goutte { border-radius: 50% 50% 50% 0; }
.carte  { border-radius: 28px 28px 28px 0; }
```

## Contenu du dossier

- `logo/` : fichiers définitifs, en SVG et en PNG transparent.
- `maquettes/identite/` : les huit planches de l'identité.
- `maquettes/recherches-logo/` : les propositions étudiées avant le choix final. Ne pas les utiliser comme logo.
