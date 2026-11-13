# Revue SEO des 12 pages commerciales existantes (Partie B)

Ce document récapitule l'optimisation sémantique, éditoriale et technique réalisée sur les **12 pages commerciales FR** existantes de `primevisionsolutions.fr`.

---

## 1. Principes directeurs respectés

- **Zéro invention** : aucun nom de client, témoignage, chiffre non vérifiable, certification ni volume de recherche inventé.
- **Intégrité commerciale** : tous les prix de départ HT, délais indicatifs et engagements contractuels proviennent exclusivement de `config/catalog.php` (strictement identiques à `/tarifs`).
- **Anti-cannibalisation** :
  - `/` cible l'offre nationale généraliste TPE/PME pilotée depuis Paris (`Agence web à Paris pour TPE et PME | Prime Vision`), tandis que `/agence-web-paris` (Partie C2, en brouillon par défaut) cible spécifiquement l'ancrage local Paris 8e / Île-de-France (rendez-vous au 25 rue de Ponthieu, tissu économique francilien).
  - `/tarifs` porte l'intention commerciale et transactionnelle (`tarif création site internet`, grille de forfaits HT + simulateur + devis écrit), tandis que `/blog/prix-site-internet-tpe-pme` couvre l'intention informative (fourchettes du marché, critères de comparaison de devis, coûts cachés).
- **Interrupteur `/admin/`** : l'option `show_seo_editorial_blocks` dans `/admin/settings.php` permet d'activer ou de masquer à tout moment les sections d'approfondissement éditorial ajoutées sur les 8 pages de service et sur `/audit-gratuit`, sans suppression de données.

---

## 2. Tableau récapitulatif des 12 pages optimisées

| # | URL | Mot-clé principal | Nouveau `<title>` (`<= 60` c.) | Long. `<title>` | Nouvelle méta-description (`140–155` c.) | Long. desc. | Volume `<main>` | FAQ JSON-LD |
|---|---|---|---|---:|---|---:|---:|---:|
| 1 | `/` | `agence web Paris` | `Agence web à Paris pour TPE et PME \| Prime Vision` | 49 c. | `Votre agence web Paris dédiée aux TPE et PME : sites internet, applications métiers et IA à tarifs clairs. Demandez votre devis gratuit sans engagement.` | 152 c. | ~1 420 mots | 5 Q/R |
| 2 | `/services` | `services web PME` | `Services web, mobile, data et IA pour PME \| Prime Vision` | 56 c. | `Découvrez nos services web PME : création de sites, boutiques, applications mobiles, BI et chatbots IA sur mesure. Demandez un devis écrit gratuit.` | 147 c. | ~1 590 mots | 5 Q/R |
| 3 | `/creation-site-web` | `création site internet professionnel` | `Création de site internet professionnel \| Prime Vision` | 54 c. | `Spécialiste création site internet professionnel pour TPE et PME : design mobile-first, SEO et code 100 % à vous dès 790 € HT. Demandez un devis gratuit.` | 153 c. | ~1 520 mots | 6 Q/R |
| 4 | `/creation-boutique-en-ligne` | `création site e-commerce` | `Création de site e-commerce sur mesure \| Prime Vision` | 53 c. | `Votre création site e-commerce sur mesure dès 1 900 € HT : catalogue SEO, paiement 3D Secure, livraisons et gestion simple. Demandez votre devis gratuit.` | 153 c. | ~1 488 mots | 6 Q/R |
| 5 | `/application-sur-mesure` | `application web sur mesure` | `Application web et logiciel métier sur mesure \| Prime Vision` | 60 c. | `Développement d’application web sur mesure pour PME : remplacez vos tableurs par un outil métier fiable, code livré dès 2 900 € HT. Devis gratuit écrit.` | 152 c. | ~1 369 mots | 6 Q/R |
| 6 | `/developpement-application-mobile-ios-android` | `création application mobile` | `Création d’application mobile iOS et Android \| Prime Vision` | 59 c. | `Projet de création application mobile iOS et Android (Flutter, React Native) : mode hors-ligne, API et publication stores. Simulez votre devis gratuit.` | 151 c. | ~1 484 mots | 6 Q/R |
| 7 | `/chatbot-ia-et-automatisation` | `chatbot IA entreprise` | `Chatbot IA pour entreprise et automatisation \| Prime Vision` | 59 c. | `Déployez un chatbot IA entreprise cadré sur vos documents et automatisez vos flux métiers 24h/24 dès 990 € HT. Testez la démo ou demandez un devis.` | 147 c. | ~1 493 mots | 6 Q/R |
| 8 | `/analyse-ingenierie-donnees-data-science` | `tableau de bord BI PME` | `Tableaux de bord BI et data pour PME \| Prime Vision` | 51 c. | `Mettez en place un tableau de bord BI PME connecté à vos logiciels : pipelines ETL, entrepôt SQL et KPIs en temps réel. Demandez votre devis gratuit.` | 149 c. | ~1 497 mots | 6 Q/R |
| 9 | `/design-ui-ux` | `agence UX UI` | `Agence UX/UI : audit, maquettes, prototype \| Prime Vision` | 57 c. | `Notre agence UX UI conçoit vos parcours, maquettes mobile/desktop et prototypes cliquables avant de coder dès 690 € HT. Demandez votre devis gratuit.` | 149 c. | ~1 405 mots | 6 Q/R |
| 10 | `/maintenance-site-web` | `maintenance site internet` | `Maintenance de site internet et sécurité \| Prime Vision` | 55 c. | `Forfait maintenance site internet sans engagement dès 49 € HT/mois : correctifs de sécurité, sauvegardes et supervision 24/7. Demandez un audit gratuit.` | 152 c. | ~1 422 mots | 6 Q/R |
| 11 | `/audit-gratuit` | `audit site internet gratuit` | `Audit de site internet gratuit en ligne \| Prime Vision` | 54 c. | `Lancez un audit site internet gratuit en ligne : score sur 100, SEO, vitesse, sécurité HTTPS, mobile et rapport PDF immédiat. Testez votre URL maintenant.` | 154 c. | ~985 mots | 4 Q/R |
| 12 | `/tarifs` | `tarif création site internet` | `Tarifs création site internet et application \| Prime Vision` | 59 c. | `Consultez chaque tarif création site internet, e-commerce, application sur mesure et IA : prix de départ HT publics. Simulez ou demandez un devis gratuit.` | 154 c. | ~1 892 mots | 5 Q/R |

---

## 3. Contrôle de présence du mot-clé principal

Sur chacune des 12 pages ci-dessus, la présence du mot-clé cible a été vérifiée automatiquement dans le HTML rendu sur :

1. Le titre principal `<h1>` unique ;
2. Les **100 premiers mots** visibles de `<main>` ;
3. Au moins un sous-titre `<h2>` ;
4. L'attribut `alt` d'au moins une balise `<img>` pertinente (y compris l'ajout de visuels dédiés `svc-ai`, `svc-web` et `tarifs` sur `/chatbot-ia-et-automatisation`, `/audit-gratuit` et `/tarifs`).

---

## 4. Structure éditoriale des 8 pages de service (1 200 à 1 600 mots)

Chaque fiche de service dans `content/services-content.php` et `pages/service.php` couvre désormais :

1. **Cibles & problèmes résolus** (`intro` en 3 paragraphes + 4 profils `who`) ;
2. **Livrables & garanties** (`inc` en 6 cartes détaillant fonctionnalités, accompagnement et propriété à 100 % du code source et des accès) ;
3. **Déroulement & délais indicatifs** (`how` en 4 jalons reprenant fidèlement les délais de `config/catalog.php`) ;
4. **Choix technologiques expliqués** (`tech_section` : PHP 8 / Symfony, Java / Spring Boot, Angular / TypeScript, Flutter / React Native, PostgreSQL / MySQL, Python / ETL / Power BI, Docker / CI-CD et la raison métier de chaque brique) ;
5. **Repères budgétaires, simulateurs & prototypes** (`proto_section` : renvoi vers `/tarifs#<service>`, vers le simulateur correspondant et vers les démonstrateurs `/realisations/<slug>` explicitement étiquetés *« Prototype de démonstration conçu par notre équipe — il ne s'agit pas d'une réalisation livrée à un client réel »*) ;
6. **FAQ enrichie (6 questions/réponses par service)** balisée automatiquement en `FAQPage` JSON-LD à côté du schéma `Service`.

---

## 5. Enrichissement de `/audit-gratuit` (800 à 1 200 mots)

Sous l'outil interactif d'analyse en direct (`pages/audit-gratuit.php`), une section pédagogique complète (~985 mots visibles au total sur `<main>`) détaille :

- Ce qui est contrôlé en direct (SEO sémantique, performance serveur/TTFB/WebP, sécurité HTTPS/HSTS/CSP/RGPD, ergonomie mobile et conversion) ;
- La grille de lecture du score sur 100 (`> 80`, `55–79`, `< 55`) et l'ordre de priorité des corrections ;
- Les suites opérationnelles concrètes avec liens contextuels vers `/maintenance-site-web` et `/contact` ;
- Le balisage combiné `WebApplication` + `FAQPage` en JSON-LD.
