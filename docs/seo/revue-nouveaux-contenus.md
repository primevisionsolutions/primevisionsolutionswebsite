# Revue des nouveaux contenus en brouillon — Partie C (C1, C2, C3)

Ce document récapitule les **9 nouveaux contenus créés en statut `brouillon` (`draft`)** dans le cadre de la Partie C :
- **C1 — 4 pages sectorielles** alignées sur les prototypes existants de `/realisations` (`content/pages/*.php`)
- **C2 — 1 page locale légitime** dédiée à l’implantation parisienne au 25 rue de Ponthieu, 75008 Paris (`content/pages/agence-web-paris.php`, sans aucune page satellite d’autres villes)
- **C3 — 4 articles de blog comparatifs et budgétaires** (`content/articles/*.php`)

---

## 1. Garantie d’isolation tant que les contenus sont en brouillon

Par défaut (avant toute action manuelle de publication dans `/admin/`), les 9 contenus respectent strictement les invariants suivants :
- **Code HTTP public :** `404 Not Found` sur chacune des 9 URLs publiques.
- **Sitemap XML (`/sitemap.xml`) :** **aucune** des 9 URLs n’y figure tant qu’elle est en brouillon (le sitemap reste exactement à **42 URLs FR** avec la base SQLite initialisée / 38 hors réalisations SQLite).
- **Menus & navigation :** `menu = false` sur toutes les pages C1/C2 ; aucune entrée ajoutée aux menus d’en-tête ou de pied de page.
- **Maillage interne automatique (A1) :** `pvs_default_seo_links()` pré-câble déjà ces 9 slugs vers leurs services parents et prototypes associés, mais filtre dynamiquement tout contenu non publié — **zéro lien cassé (`404`) n’est affiché sur les pages publiques**. Dès qu’une page ou un article passe en statut `Publié` dans `/admin/`, son maillage bidirectionnel s’active automatiquement et le cache HTTP (`HttpCache`) est purgé.
- **Prévisualisation privée :** chaque brouillon dispose d’un lien **Aperçu** signé (`?preview=<jeton_hmac>`) accessible depuis `/admin/pages.php` ou `/admin/articles.php`, servi avec `X-Robots-Tag: noindex, nofollow` et `Cache-Control: no-store, private, max-age=0`.

---

## 2. Tableau récapitulatif et métriques vérifiées (C1, C2, C3)

| Sous-partie | URL cible | Mot-clé principal | `<title>` (longueur) | `meta description` (longueur) | Mots (corps+FAQ / `<main>`) | JSON-LD émis à la publication |
| :--- | :--- | :--- | :--- | :---: | :---: | :--- |
| **C1** | `/creation-site-internet-restaurant` | `création site internet restaurant` | `Création de site internet pour restaurant \| Prime Vision` (**56 c.**) | 149 c. | 996 / 1 218 mots | `Service`, `BreadcrumbList`, `FAQPage` (5 Q/R) |
| **C1** | `/creation-site-internet-architecte` | `création site internet architecte` | `Création de site internet pour architecte \| Prime Vision` (**56 c.**) | 149 c. | 908 / 1 134 mots | `Service`, `BreadcrumbList`, `FAQPage` (5 Q/R) |
| **C1** | `/logiciel-sur-mesure-cabinet-medical` | `logiciel sur mesure cabinet médical` | `Logiciel sur mesure pour cabinet médical \| Prime Vision` (**55 c.**) | 149 c. | 930 / 1 112 mots | `Service`, `BreadcrumbList`, `FAQPage` (5 Q/R) |
| **C1** | `/chatbot-ia-garage-automobile` | `chatbot IA garage automobile` | `Chatbot IA pour garage et centre auto \| Prime Vision` (**52 c.**) | 152 c. | 909 / 1 104 mots | `Service`, `BreadcrumbList`, `FAQPage` (5 Q/R) |
| **C2** | `/agence-web-paris` | `agence web Paris` | `Agence web à Paris 8e : sites, apps et IA \| Prime Vision` (**56 c.**) | 154 c. | 978 / 1 259 mots | `BreadcrumbList`, `FAQPage` (5 Q/R), `ProfessionalService` |
| **C3** | `/blog/site-vitrine-ou-site-ecommerce` | `site vitrine ou site e-commerce` | `Site vitrine ou site e-commerce : guide PME \| Prime Vision` (**58 c.**) | 149 c. | 1 615 / 1 760 mots | `BlogPosting`, `BreadcrumbList` |
| **C3** | `/blog/wordpress-ou-site-sur-mesure-pme` | `WordPress ou site sur mesure` | `WordPress ou site sur mesure pour une PME ? \| Prime Vision` (**58 c.**) | 150 c. | 1 519 / 1 667 mots | `BlogPosting`, `BreadcrumbList` |
| **C3** | `/blog/combien-coute-chatbot-ia-pme` | `prix chatbot IA` | `Prix chatbot IA PME : budget et vrais coûts \| Prime Vision` (**58 c.**) | 152 c. | 1 405 / 1 548 mots | `BlogPosting`, `BreadcrumbList` |
| **C3** | `/blog/flutter-ou-react-native-application-mobile` | `Flutter ou React Native` | `Flutter ou React Native : comparatif mobile \| Prime Vision` (**58 c.**) | 148 c. | 1 507 / 1 646 mots | `BlogPosting`, `BreadcrumbList` |

---

## 3. Points de conformité métier et déontologique vérifiés

- **Prototypes explicitement qualifiés comme prototypes (C1) :** chacune des 4 pages sectorielles C1 encadre le lien vers la fiche `/realisations/*` correspondante d’un bandeau explicite **« Prototype de démonstration — pas un client réel »**, sans aucun nom de client ni témoignage inventé.
- **Santé, RGPD & hébergement HDS (`/logiciel-sur-mesure-cabinet-medical`) :** la page précise explicitement que **Prime Vision Solutions n’est pas elle-même hébergeur certifié HDS** ni éditeur homologué SESAM-Vitale / LAP, et que toute application manipulant des données de santé à caractère personnel au sens de l’article L.1111-8 du Code de la santé publique est déployée chez un **prestataire d’hébergement tiers certifié HDS** souscrit au nom de la structure médicale, avec AIPD/DPIA menée avec son DPO.
- **Complémentarité `/` vs `/agence-web-paris` (C2) :** la page d’accueil `/` conserve son positionnement généraliste TPE/PME partout en France, tandis que `/agence-web-paris` traite spécifiquement l’ancrage local au **25 rue de Ponthieu, 75008 Paris** (accueil sur rendez-vous ou visio, Paris & Île-de-France + France entière), relie `/` et `/services`, et utilise un **lien externe Google Maps** (`target="_blank" rel="noopener"`) afin de conserver intacte la politique `Content-Security-Policy` stricte sans ajouter de domaine d’iframe externe. **Aucune page satellite pour d’autres villes n’a été créée.**
- **Cohérence tarifaire intégrale :** tous les montants hors taxes mentionnés sur C1, C2 et C3 proviennent exclusivement de `config/catalog.php` (`/tarifs`).

---

## 4. Liste exhaustive des marqueurs `[À COMPLÉTER : …]` à renseigner avant publication

Avant de passer un contenu du statut `Brouillon` au statut `Publié`, remplacer les marqueurs suivants dans `/admin/pages.php` ou `/admin/articles.php` :

1. **`/agence-web-paris` (`content/pages/agence-web-paris.php`) :**
   - `[À COMPLÉTER : modalités pratiques d’accueil sur rendez-vous au 25 rue de Ponthieu (ex. créneaux, accès métro Franklin D. Roosevelt / Saint-Philippe-du-Roule) selon l’organisation souhaitée par la direction]`
2. **`/blog/site-vitrine-ou-site-ecommerce` (`content/articles/site-vitrine-ou-site-ecommerce.php`) :**
   - `[À COMPLÉTER : auteur]` *(à remplacer ou supprimer une fois le vrai membre de l’équipe créé dans `/admin/equipe.php` et sélectionné dans le champ Auteur)*
   - `[À COMPLÉTER : retour d'expérience de l'équipe sur l'arbitrage site vitrine vs lancement progressif e-commerce]`
3. **`/blog/wordpress-ou-site-sur-mesure-pme` (`content/articles/wordpress-ou-site-sur-mesure-pme.php`) :**
   - `[À COMPLÉTER : auteur]`
   - `[À COMPLÉTER : retour d'expérience de l'équipe sur la maintenance WordPress vs développement PHP/Symfony sur mesure]`
4. **`/blog/combien-coute-chatbot-ia-pme` (`content/articles/combien-coute-chatbot-ia-pme.php`) :**
   - `[À COMPLÉTER : auteur]`
   - `[À COMPLÉTER : retour d'expérience de l'équipe sur le cadrage documentaire RAG et la maîtrise des coûts d'API IA]`
5. **`/blog/flutter-ou-react-native-application-mobile` (`content/articles/flutter-ou-react-native-application-mobile.php`) :**
   - `[À COMPLÉTER : auteur]`
   - `[À COMPLÉTER : retour d'expérience de l'équipe sur un arbitrage technique entre Flutter, React Native et natif]`

---

## 5. Procédure de relecture et de publication depuis `/admin/`

### Pour les 5 pages C1 et C2 (`/admin/pages.php`)
1. Ouvrir **`/admin/pages.php`** : les 5 pages apparaissent avec le badge **Brouillon**.
2. Cliquer sur **Aperçu** pour relire la page en conditions réelles (`?preview=…`, non indexable).
3. Cliquer sur **Modifier** (`/admin/pages.php?a=<slug>`), ajuster le texte ou remplacer le bloc `[À COMPLÉTER : …]` sur `/agence-web-paris`, passer le champ **Statut** de `Brouillon` à **`Publié`**, puis cliquer sur **Enregistrer** (les blocs FAQ et données structurées `Service` / `FAQPage` sont automatiquement conservés).

### Pour les 4 articles C3 (`/admin/articles.php`)
1. Ouvrir **`/admin/articles.php`** : les 4 articles apparaissent avec le badge **Masqué / Brouillon**.
2. Cliquer sur **Modifier** (`/admin/articles.php?a=<slug>`), puis sur **« Convertir pour modifier librement »** afin de remplacer les deux mentions `[À COMPLÉTER : …]` par le retour d’expérience réel de l’équipe.
3. Dans l’encadré **Signature éditoriale (E-E-A-T)** et **Maillage interne**, sélectionner le vrai profil auteur créé dans `/admin/equipe.php`, vérifier les services/articles liés, passer le statut sur **`Publié`** et enregistrer.
