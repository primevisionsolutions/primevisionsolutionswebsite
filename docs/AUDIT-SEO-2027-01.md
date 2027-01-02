# Audit SEO et poids, site local contre site en ligne (2 janvier 2027)

## Comment la mesure a été faite

- Parcours des deux sites à partir du plan du site et des liens internes, sans les variantes à paramètres (`?lang=`, `?service=`) : 44 pages en local, 44 pages et 16 images agrandies en ligne.
- Adresses et fichiers du site en ligne rejoués sur le site local.
- Poids : taille des fichiers référencés par les pages. Le serveur local ne compresse pas, la production le fera (`mod_deflate` est prévu dans `.htaccess`).
- Non mesuré : score Lighthouse ou PageSpeed, vitesse réelle sur IONOS, positions et volumes Google (il faut Search Console ou un outil payant).

## En résumé

La partie technique est bonne. Le problème est le texte que Google lit : la refonte a remplacé presque tous les titres à mots clés par des slogans. **Mis en ligne tel quel, le site risque de perdre une partie de son référencement.**

## Ce qui est bien

- Les 44 adresses du plan du site en ligne existent en local, avec le même plan du site. Aucune page en ligne ne manque.
- Aucun lien interne cassé, aucune ancre cassée, aucun fichier manquant dans les pages locales. Le site en ligne, lui, a une image cassée (`/assets/img/photos/cta.jpg`) et quatre ancres cassées sur `/realisations`.
- `/index.php`, `/services/`, `/blog/` redirigent en 301. Page 404 correcte et en `noindex`.
- `robots.txt` identique, `security.txt` et manifeste présents.
- Un seul `h1` par page, adresse canonique partout, titres et descriptions tous différents.
- Aucune image sans attribut `alt`, toutes les images ont leurs dimensions, 170 sur 189 en chargement différé.
- Images en WebP, polices hébergées sur le site, JavaScript très léger (18 Ko au total).
- Volume de texte proche de l'ancien : 37 800 mots contre 41 000.

## Critique, à corriger avant la mise en ligne

### C1. Titres Google sans mots clés

| Page | En ligne | Local |
|---|---|---|
| Accueil | Agence web à Paris pour TPE et PME | Votre vision prend vie sur le web |
| Création de site | Création de site internet professionnel | Le site web qui donne envie de vous choisir |
| Boutique | Création de site e-commerce sur mesure | Vendez aussi quand le rideau est baissé |
| Application | Application web et logiciel métier sur mesure | Le logiciel qui travaille comme vous |
| Mobile | Création d'application mobile iOS et Android | Une place dans leur poche |
| Design | Agence UX/UI : audit, maquettes, prototype | Beau à voir, simple à utiliser |
| Assistant | Chatbot IA pour entreprise et automatisation | Il répond, même quand vous dormez |
| Données | Tableaux de bord BI et data pour PME | Vos chiffres, enfin d'accord |
| Maintenance | Maintenance de site internet et sécurité | Votre site, toujours en forme |
| Tarifs | Tarifs création site internet et application | Combien ça coûte ? |
| Contact | Devis site web, application ou chatbot IA | Racontez-nous votre projet |

Même constat pour Services, Réalisations, Blog, À propos, Carrières, les simulateurs et le configurateur. Le titre est le signal le plus fort d'une page. Le corriger ne change rien au design.

### C2. Des expressions ont disparu des textes

| Expression | En ligne | Local |
|---|---|---|
| « e-commerce » (page Boutique) | 11 fois, dans le titre | 0 |
| « chatbot IA » (page Assistant) | 12 fois, dans le titre | 0 |
| « application web », « logiciel métier » (page Application) | 8 et 3 fois | 0 |
| « UX/UI » (page Design) | 8 fois | 0 |
| « business intelligence » (page Données) | 4 fois | 0 |
| « maintenance de site » (page Maintenance) | 4 fois | 0 |
| « application mobile » (page Mobile) | 9 fois | 2 |
| « PME » (accueil) | 8 fois, dans le titre | 1 |

### C3. Aucune image de partage

Sur les 44 pages, 43 n'ont aucune `og:image` ; seul un article, qui a sa propre image, en a une. Un lien partagé sur LinkedIn ou WhatsApp s'affiche sans visuel. Le site actuel en a une partout.

### C4. Données structurées appauvries

Le site en ligne se déclare `Organization` + `ProfessionalService` (logo, image, nom légal, catalogue d'offres) sur toutes les pages, et `WebSite`. En local, il ne reste qu'une `Organization` sans logo ni image sur l'accueil, et rien sur plusieurs pages. Cela compte pour une recherche locale comme « agence web Paris ».

### C5. Réglages de mise en production

En local, le canonique, le plan du site et les liens de partage sont en `http://localhost`. C'est normal ici, mais en production `APP_URL=https://primevisionsolutions.fr` et `APP_RELEASE` sont obligatoires. Sans `APP_RELEASE`, les fichiers statiques ne sont pas mis en cache.

## À améliorer

| Sujet | Constat |
|---|---|
| Descriptions | Trop courtes ou sans mot clé (accueil : 80 signes, configurateur : 65). 3 dépassent 160 signes. |
| Titres longs | 15 titres dépassent 60 signes, coupés dans Google, à cause de « Prime Vision Solutions » en suffixe. |
| `h1` | Des slogans. Voir la décision à prendre plus bas. |
| Image principale | Sur la boutique, une image visible à l'écran est en chargement différé (`sv37.webp`). |
| Tailles d'images | Une seule version par image. L'accueil envoie des images de 1 350 px pour 351 px affichés sur mobile. |
| Cache | Les fichiers de `/media/` n'ont pas de durée de cache. |
| Articles | 9 des 10 articles importés n'ont aucune image. |
| Anciennes images | `/assets/img/og-image.png` et `logo-full.png` disparaîtront ; elles sont citées dans les données structurées actuelles. |
| Pages d'arrivée | Aucune page ne vise « agence web Paris » autrement que l'accueil (choix à garder). |

## Poids

### Par page (avant compression serveur)

| Page | HTML | CSS | Images | Poids des images |
|---|---|---|---|---|
| Accueil | 163 Ko | 126 Ko | 29 | **4 400 Ko** |
| Configurateur | 148 Ko | 173 Ko | 17 | 820 Ko |
| Création de site | 112 Ko | 99 Ko | 7 | 620 Ko |
| Application mobile | 125 Ko | 100 Ko | 6 | 500 Ko |
| Boutique | 136 Ko | 106 Ko | 8 | 430 Ko |
| Autres pages | 80 à 150 Ko | 70 à 115 Ko | 0 à 5 | 0 à 430 Ko |

L'accueil entièrement défilé pèse environ 4,2 Mo sur ordinateur. C'est la seule page lourde.

### Images

- `public/assets/images` : 94 fichiers, 10,1 Mo. Trois dépassent 300 Ko : `boutique.webp` (546 Ko), `garage.webp` (420 Ko), `resto.webp` (415 Ko).
- `public/media` : 238 fichiers, 11,4 Mo, tous sous 100 Ko. Beaucoup ne sont affichés nulle part (probablement des essais d'envoi) : à vérifier avant la mise en ligne.
- Essai de recompression en qualité 74 : **10,3 Mo → 5,8 Mo**. Avec une version mobile de 800 px : **environ 3 Mo**. La qualité visuelle reste à contrôler à l'œil.

En comparaison, les plus grosses images du site en ligne sont des PNG de 500 à 720 Ko.

## Mots clés

Les volumes ci-dessous ne sont **pas fiables** : ils viennent d'un seul site d'agence ([webtrafic.fr](https://webtrafic.fr/agence-web-paris)), avec des dates incohérentes. Ils donnent seulement un ordre de grandeur, par mois.

| Expression | Volume indicatif | Page visée | Priorité |
|---|---|---|---|
| création site internet | 6 600 (France) | `/creation-site-web` | Haute, très concurrentielle |
| agence web paris | 1 900 | `/` | Haute, concurrentielle |
| création site internet paris | 590 | `/creation-site-web` | Haute |
| création site vitrine | 590 | `/creation-site-web` | Moyenne, plus accessible |
| prix création site internet | non mesuré | `/tarifs`, article « prix » | Haute, intention d'achat |
| création site e-commerce, boutique en ligne | non mesuré | `/creation-boutique-en-ligne` | Haute |
| chatbot IA entreprise | non mesuré | `/chatbot-ia-et-automatisation` | Haute, sujet en croissance |
| création application mobile | non mesuré | page mobile | Moyenne |
| application sur mesure, logiciel métier | non mesuré | `/application-sur-mesure` | Moyenne, visiteurs qualifiés |
| maintenance site web | non mesuré | `/maintenance-site-web` | Moyenne |
| audit de site gratuit | non mesuré | `/audit-gratuit` | Moyenne, attire des prospects |
| agence UX UI, tableau de bord PME | non mesuré | design, données | Plus faible |

Les recherches d'agences à Paris sont dominées par des annuaires. L'entreprise est déjà inscrite sur [La Fabrique du Net](https://www.lafabriquedunet.fr/agences/agence/prime-vision-solutions). Le site actuel n'est pas ressorti sur la recherche de son propre nom (recherche faite depuis les États-Unis, à vérifier depuis la France).

## Les `h1`

Les titres visibles ont été validés dans les maquettes et ne changent pas : les mots clés vont dans le titre Google, la description et le texte d'introduction. Seule exception, décidée le 2 janvier 2027 : une petite ligne visible « Agence web à Paris » au-dessus du slogan de l'accueil, incluse dans le `h1`.

## Hors code, à faire par vous

1. Google Search Console : vérifier le domaine, envoyer le plan du site, relever les positions **avant** la bascule pour comparer après.
2. Fiche Google Business Profile au 25 rue de Ponthieu.
3. Avis de vrais clients, liens depuis des partenaires et des annuaires.
4. Après la mise en ligne : PageSpeed Insights sur l'accueil et une page de service.

## Points à ne pas retenir

- Les extraits « FAQ » dans Google auraient disparu en 2026 selon plusieurs blogs SEO (non vérifié chez Google) : le balisage FAQ peut rester, sans rien en attendre.
- Réunir ou minifier le CSS : gain faible une fois la compression active.
