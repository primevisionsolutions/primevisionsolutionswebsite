# Prompt 38. Référencement et poids

## Objectif

Appliquer en une seule fois les corrections de `docs/AUDIT-SEO-2027-01.md`, avant la mise en ligne. Les huit lots se font à la suite, sans attendre d'accord entre eux.

## À lire avant tout

`AGENTS.md`, `docs/AUDIT-SEO-2027-01.md`, `docs/prompts/28-referencement.md`, `docs/GLOSSAIRE-ANGLAIS.md`, `config/content/*.php`, `config/content/en/*.php`, `templates/site/partials/seo.html.php`, `src/Seo/`, `public/.htaccess`, `docs/MISE-EN-LIGNE.md`.

## Règles générales

- Branche `feature/38-seo` depuis `develop`. Un commit par lot. Aucun push, aucune fusion.
- **Le design ne change pas** : ni mise en page, ni couleurs, ni animations, ni `h1`. Seule exception, demandée par l'utilisateur le 2027-01-02 : la petite ligne du `h1` de l'accueil (lot 2).
- Aucun texte sur des commissions. Aucun chiffre, avis, note, client ou promesse qui n'est pas déjà sur le site. SIREN 130 493 570 ; ni SIRET ni TVA.
- Toute valeur modifiable dans le dashboard le reste.
- Si un texte a déjà été enregistré en base, la valeur en base l'emporte sur la valeur par défaut. Mets à jour les deux avec une commande rejouable, qui ne remplace que les valeurs restées identiques à l'ancien défaut et signale les autres.
- Les migrations déjà appliquées ne sont pas modifiées.
- Si un point est impossible ou contredit le code, fais les autres, puis signale-le dans le rapport. Ne le remplace pas par autre chose.

## Lot 1. Titres Google et descriptions

Section « Référencement Google » de chaque page. Titres exacts à utiliser :

| Adresse | Titre |
|---|---|
| `/` | Agence web à Paris pour TPE et PME \| Prime Vision |
| `/services` | Services web, mobile, data et IA pour PME \| Prime Vision |
| `/creation-site-web` | Création de site internet professionnel \| Prime Vision |
| `/creation-boutique-en-ligne` | Création de site e-commerce et boutique en ligne |
| `/application-sur-mesure` | Application web et logiciel métier sur mesure |
| `/developpement-application-mobile-ios-android` | Création d’application mobile iOS et Android |
| `/design-ui-ux` | Agence UX/UI : audit, maquettes, prototype |
| `/chatbot-ia-et-automatisation` | Chatbot IA pour entreprise et automatisation |
| `/analyse-ingenierie-donnees-data-science` | Tableaux de bord BI et data pour PME |
| `/maintenance-site-web` | Maintenance de site internet et sécurité |
| `/tarifs` | Tarifs création site internet et application |
| `/realisations` | Réalisations : sites web, applications et IA |
| `/blog` | Blog web, e-commerce et IA pour TPE et PME |
| `/about` | À propos : agence web à Paris \| Prime Vision |
| `/contact` | Devis site web, application ou chatbot IA |
| `/carrieres` | Carrières et offres d’emploi à Paris \| Prime Vision |
| `/audit-gratuit` | Audit de site internet gratuit en ligne |
| `/simulateur` | Simulateur de budget site web \| Prime Vision |
| `/simulateur-mobile` | Simulateur de prix d’application mobile |
| `/configurateur-style` | Configurateur de style de site web |
| `/demo-ia` | Démo chatbot IA : essayez un assistant métier |

- Les réalisations, qui se terminent aujourd'hui par « – Prime Vision Solutions », prennent le suffixe « | Prime Vision ». Aucun titre ne dépasse 60 signes (hors articles, déjà bons, et `/services`).
- Descriptions : 120 à 155 signes, une phrase ou deux, avec l'expression principale de la page et la fin « devis gratuit » ou équivalente. Rédige-les uniquement à partir du texte déjà présent sur la page. Les anciennes descriptions de `reference/site-actuel/` servent de modèle, pas de source : ne reprends aucune affirmation absente du nouveau site.
- Anglais : mêmes pages, titres et descriptions traduits selon le glossaire.

## Lot 2. Expressions dans le texte

Sans allonger les blocs ni changer leur mise en page, fais apparaître chaque expression dans le texte visible de sa page, d'abord dans le paragraphe d'introduction sous le `h1`, puis dans un ou deux textes plus bas. Deux à quatre occurrences naturelles, jamais de liste de mots.

| Page | Expressions |
|---|---|
| `/` | agence web à Paris, TPE et PME |
| `/creation-site-web` | création de site internet, site vitrine, Paris |
| `/creation-boutique-en-ligne` | site e-commerce, boutique en ligne |
| `/application-sur-mesure` | application web, logiciel métier, sur mesure |
| `/developpement-application-mobile-ios-android` | application mobile, iOS, Android |
| `/design-ui-ux` | design UX/UI, maquettes |
| `/chatbot-ia-et-automatisation` | chatbot IA, automatisation |
| `/analyse-ingenierie-donnees-data-science` | tableau de bord, business intelligence |
| `/maintenance-site-web` | maintenance de site internet |
| `/tarifs` | prix, création de site internet |
| `/audit-gratuit` | audit de site internet, audit SEO |

### Petite ligne du `h1` de l'accueil

- Au-dessus de « Votre vision », une ligne visible « Agence web à Paris », placée **dans** le `h1`, en premier élément et sur sa propre ligne. En anglais : « Web agency in Paris ».
- Nouveau champ texte dans le contenu de l'accueil, modifiable dans le dashboard (40 signes au plus). S'il est vide, rien ne s'affiche.
- Style discret, avec les jetons existants : police du texte courant, petite taille (environ 14 à 18 px), graisse moyenne, contraste AA sur le fond. Ni pastille, ni icône.
- Le slogan garde sa taille, ses couleurs et ses animations. La ligne apparaît avec le même mouvement d'entrée que le reste du bloc et respecte le bouton de pause et `prefers-reduced-motion`.
- Les boutons de l'ouverture restent visibles au premier écran à 375 × 812 et 1366 × 768. Joins au rapport une capture de chaque taille.
- Le texte lu dans le `h1` sépare la ligne et le slogan par une espace.

Respecte les longueurs maximales des champs. Fais la même chose en anglais. Donne dans le rapport l'ancien et le nouveau texte de chaque champ modifié.

## Lot 3. Image de partage

- Chaque page sans image propre utilise sa photo d'ouverture (celle de la page elle-même) en `og:image`, en adresse absolue, avec largeur, hauteur et texte alternatif.
- Pages sans photo : une image par défaut de 1200 × 630, au format PNG ou JPEG, composée avec le logo officiel de `design-elements/logo/` sur le fond de l'identité. Aucune photo, aucun slogan ajouté. Elle est remplaçable depuis les réglages du dashboard.
- Accueil, blog, services et toute page publique doivent avoir une `og:image` qui répond 200. Ferme C12 dans `docs/QUESTIONS.md`.

## Lot 4. Données structurées

- Organisation sur toutes les pages : type `["Organization","ProfessionalService"]`, `@id` stable, `name`, `legalName` « PRIME VISION SOLUTIONS », `url`, `logo` (ImageObject), `image`, adresse, téléphone, e-mail, `sameAs`, `areaServed` France. Les valeurs viennent des réglages.
- `WebSite` sur l'accueil.
- `Service.provider` pointe vers l'`@id` de l'organisation.
- Aucune note, aucun avis, aucun salaire, aucun horaire non saisi. Le JSON-LD reste valide en français et en anglais.

## Lot 5. Images

- Commande rejouable qui recompresse les WebP de `public/assets/images` (qualité 74 à 78) et ne garde le résultat que s'il est plus léger d'au moins 10 %. Les originaux restent dans l'historique Git.
- Versions mobiles de 800 px pour les images de plus de 800 px, servies avec `srcset` et `sizes`, y compris pour les images choisies depuis le dashboard quand la variante existe.
- Cible : aucune image au-dessus de 250 Ko ; accueil sous 2 Mo sur un téléphone, page entière défilée.
- Aucune image visible au premier écran en `loading="lazy"` (au moins la boutique). L'image principale a `fetchpriority="high"`.
- Ouvre les trois images les plus réduites et celles de l'accueil pour vérifier qu'elles restent nettes. N'en remplace aucune.
- `public/media` : liste les fichiers que rien ne référence dans la base. Ne supprime rien.

## Lot 6. Cache et anciennes adresses

- `.htaccess` : cache d'un an `immutable` pour `/media/` (les noms sont uniques) ; 7 jours pour les fichiers de `/assets/` servis sans version.
- `/assets/img/og-image.png` et `/assets/img/logo-full.png` redirigent en 301 vers la nouvelle image de partage et le nouveau logo.

## Lot 7. Production

- Dans `docs/MISE-EN-LIGNE.md` : `APP_URL` et `APP_RELEASE` obligatoires, envoi du plan du site dans Search Console, contrôle de la compression et des en-têtes de cache sur le serveur.
- En environnement de production, une `APP_URL` en `localhost` ou en `http` écrit un avertissement dans le journal.

## Lot 8. Contrôles

Les tests sont autorisés et attendus pour ce prompt.

- Test qui parcourt toutes les adresses du plan du site, en français et en anglais : 200, un seul `h1`, titre unique, description de 120 à 160 signes pour les pages du tableau, canonique, `og:image` accessible, JSON-LD valide, expressions du lot 2 présentes.
- PHPUnit complet et PHPStan, avec la sortie dans le rapport.
- Navigateur à 375 px et 1366 px : accueil, une page de service, boutique, tarifs, contact. Aucun défilement horizontal, aucun texte coupé, animations intactes.

## Rapport final

Par lot : ce qui est fait, les fichiers touchés, les commandes à lancer en local et en production, le poids avant et après (total des images, accueil sur mobile), les textes modifiés, ce qui n'a pas pu être fait. Mets à jour `docs/SUIVI.md`.
