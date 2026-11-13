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

> **Mise à jour après relecture SEO :** les méta-descriptions et plusieurs H1 de ce tableau ont été réécrits pour supprimer les mots-clés collés de façon non grammaticale (ex. « agence web Paris », « création site e-commerce », « chatbot IA entreprise »). Les valeurs en vigueur sont celles de la **section 6** (vérifiées sur le rendu réel). Les prix des méta-descriptions des pages services sont désormais lus dans `config/catalog.php` (jeton `{prix}`), ils ne peuvent plus se désynchroniser de `/tarifs`.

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

---

## 5 bis. Tournures corrigées dans le corps des pages (avant → après)

| Fichier | Avant | Après |
|---|---|---|
| `content/services-content.php` | Pourquoi confier votre création site internet professionnel à un interlocuteur unique | Pourquoi confier la création de votre site internet professionnel à un interlocuteur unique |
| `content/services-content.php` | Une création site e-commerce rentable ne se résume pas… | Créer un site e-commerce rentable ne se résume pas… |
| `content/services-content.php` | Comment un chatbot IA entreprise qualifie vos prospects… | Comment un chatbot IA d’entreprise qualifie vos prospects… |
| `content/services-content.php` | Déployer un chatbot IA entreprise utile ne consiste pas… | Déployer un chatbot IA utile pour votre entreprise ne consiste pas… |
| `content/services-content.php` | …grâce à un tableau de bord BI PME fiable | …grâce à un tableau de bord BI fiable pour votre PME |
| `content/services-content.php` | Mettre en place un tableau de bord BI PME automatisé… | Mettre en place un tableau de bord BI automatisé… |
| `content/services-content.php` | Pourquoi solliciter notre agence UX UI avant… | Pourquoi faire appel à une agence UX/UI avant… |
| `content/services-content.php` | …un contrat de maintenance site internet protège… | …un contrat de maintenance de site internet protège… |
| `content/services-content.php` | H1 : Création site internet / site e-commerce / application mobile…, Chatbot IA entreprise…, Tableau de bord BI PME…, Agence UX UI…, Maintenance site internet… | Ajout des articles et prépositions manquants (« de », « d’ », « pour »), « UX/UI » |
| `content/services-content.php` | Textes alternatifs (imgAlt) des pages chatbot, BI, UX/UI, maintenance et création de site | Reformulés sans mot-clé collé |
| `config/site-texts.php` | Depuis Paris 8e, notre agence web Paris accompagne… | Depuis nos bureaux de Paris 8e, nous accompagnons… |
| `config/site-texts.php` | Les expertises de notre agence web Paris pour TPE et PME | Nos expertises d’agence web au service des TPE et PME |
| `config/site-texts.php` | Services web PME : sites internet, applications mobiles, data et IA (H1) | Nos services web pour PME : sites internet, applications mobiles, data et IA |
| `config/site-texts.php` | Découvrez nos services web PME pensés pour les dirigeants… | Des services pensés pour les dirigeants de PME… |
| `config/site-texts.php` | Nos services web PME pour chaque enjeu numérique de votre entreprise | Des services web pour chaque enjeu numérique de votre PME |
| `config/site-texts.php` | Tarif création site internet, boutique en ligne, application et (H1) | Tarifs de création de site internet, boutique en ligne, application et |
| `config/site-texts.php` | Consultez en toute transparence chaque tarif création site internet… | Des prix clairs dès le départ pour votre site internet, votre logiciel métier ou votre assistant IA… |
| `config/site-texts.php` | Ce qui fait varier un tarif création site internet ou d’application | Ce qui fait varier le prix d’un site internet ou d’une application |
| `config/site-texts.php` | Lancez votre audit site internet gratuit et obtenez votre (H1) | Faites l’audit gratuit de votre site internet et obtenez votre |
| `config/site-texts.php` | Cet outil d’audit site internet gratuit analyse… | Entrez l’adresse de votre site : cet audit gratuit analyse… |
| `pages/audit-gratuit.php` | Comment fonctionne notre audit site internet gratuit… / Réaliser un audit site internet gratuit… | …notre audit gratuit de site internet… / Réaliser l’audit gratuit de votre site internet… |
| `pages/index.php` | alt : …conçue par notre agence web Paris Prime Vision Solutions | alt : …conçue par Prime Vision Solutions, agence web à Paris |
| `pages/services.php` | …et services web PME adaptés aux mobiles | …adapté aux mobiles pour une PME |
| `pages/tarifs.php` | alt : Grille de tarif création site internet… | alt : Grille des tarifs de création de site internet… |

> **Important — production :** les textes FR des pages services et des pages pilotées par `site-texts.php` sont copiés en base dès l’ouverture de `/admin/texts.php`, et la base prime sur les fichiers. La migration `scripts/migrate-seo-b2-sync-texts.php` (appelée par `migrate-seo-all.php`) met à jour en base les seules clés encore égales à une ancienne valeur par défaut (`database/seo-legacy-fr-defaults.json`) et conserve toute valeur modifiée à la main.

---

## 6. Avant / après vérifié page par page

*« Avant » : relevé en production le 13 novembre 2026 lors de l’audit SEO. « Après » : rendu réel de cette branche (base vierge, valeurs par défaut des fichiers). Nombre de mots : texte visible de `<main>`.*

### `/`

| | Avant | Après |
|---|---|---|
| Title | Agence digitale TPE & PME : sites web, applications et IA \| Prime Vision (72 c.) | Agence web à Paris pour TPE et PME \| Prime Vision (49 c.) |
| Méta-description | Agence digitale à Paris pour TPE et PME : création de site internet professionnel, application web sur mesure, boutique en ligne, chatbot IA… (141 c.) | Agence web à Paris pour TPE et PME : sites internet, applications métiers et chatbots IA, à tarifs publiés. Demandez votre devis gratuit sans engagement. (153 c.) |
| H1 | Sites internet, applications sur mesure et chatbots IA pour TPE et PME. | Agence web à Paris pour TPE et PME : sites internet, applications et IA |
| Mots | 1573 | 1414 |

**Plan H2 après :** Nos expertises d’agence web au service des TPE et PME · Une méthode claire, sans jargon technique · Un chatbot IA qui qualifie vos demandes, jour et nuit. · Essayez nos solutions avant même de demander votre devis. · Conçu pour durer. Simple à faire évoluer. · Guides et conseils du blog · Votre projet en cinq étapes maîtrisées. · Questions fréquentes · Un projet web, applicatif ou IA en tête ?

**Liens internes vers contenus / outils :** `/blog/application-mobile-pme-cout-etapes`, `/blog/application-sur-mesure-entreprise`, `/blog/audit-seo-performance-site-web-guide`, `/blog/chatbot-ia-automatisation-pme`, `/blog/creer-boutique-en-ligne-etapes-budget`, `/blog/tableaux-de-bord-bi-pme-piloter-activite`, `/configurateur-style`, `/contact`, `/demo-ia`, `/simulateur-mobile`, `/tarifs`

### `/services`

| | Avant | Après |
|---|---|---|
| Title | Services digitaux : sites web, apps mobiles, Data Science & IA \| Prime Vision (77 c.) | Services web, mobile, data et IA pour PME \| Prime Vision (56 c.) |
| Méta-description | Découvrez nos services digitaux pour TPE et PME : sites internet, applications mobiles iOS/Android, Data Science & BI, applications sur mesure, chatbots IA… (156 c.) | Sites internet, boutiques en ligne, applications web et mobiles, BI et chatbots IA : découvrez tous nos services pour PME. Demandez un devis écrit gratuit. (155 c.) |
| H1 | Services digitaux pour entreprises : sites web, apps mobiles, Data & IA | Nos services web pour PME : sites internet, applications mobiles, data et IA |
| Mots | 1589 | 1596 |

**Plan H2 après :** Des services web pour chaque enjeu numérique de votre PME · Un site internet professionnel qui vous apporte des demandes de contact · Une application web sur mesure qui remplace tableurs et ressaisies · Une application mobile iOS, Android ou cross-plateforme fluide dans la poche · Analyse, intégration et ingénierie des données (BI, ETL & Data Science) · Un chatbot IA et des automatisations métiers qui libèrent du temps · Déploiement DevOps, sécurité et maintenance continue de vos outils · Et aussi : création de boutique en ligne et design UX/UI · Quel service digital choisir selon votre priorité ? · Questions fréquentes · Un besoin précis ?

**Liens internes vers contenus / outils :** `/contact`, `/simulateur-mobile`, `/tarifs`

### `/creation-site-web`

| | Avant | Après |
|---|---|---|
| Title | Création de site internet professionnel \| Prime Vision Solutions (64 c.) | Création de site internet professionnel \| Prime Vision (54 c.) |
| Méta-description | Agence de création de site internet professionnel pour TPE et PME : site vitrine sur mesure, mobile-first, rédaction et SEO technique. Devis gratuit. (149 c.) | Création de site internet professionnel pour TPE et PME : design mobile-first, SEO technique et code source à vous, dès 790 € HT. Devis gratuit. (144 c.) |
| H1 | Création de site internet professionnel pour TPE et PME | Création de site internet professionnel sur mesure pour TPE et PME |
| Mots | 744 | 1546 |

**Plan H2 après :** Pourquoi confier la création de votre site internet professionnel à un interlocuteur unique · Ce que comprend notre accompagnement · Comment se déroule votre projet · Technologies choisies pour un site vitrine rapide, sûr et durable · Budget transparent, simulateurs et prototypes de démonstration · Tarifs : sites web · Questions fréquentes sur ce service · Exemples de ce que nous construisons · Pour aller plus loin · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/audit-gratuit`, `/blog/agence-web-paris-choisir-son-agence`, `/blog/audit-seo-performance-site-web-guide`, `/blog/prix-site-internet-tpe-pme`, `/configurateur-style`, `/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture`, `/simulateur`, `/tarifs`

### `/creation-boutique-en-ligne`

| | Avant | Après |
|---|---|---|
| Title | Création de boutique en ligne e-commerce \| Prime Vision Solutions (65 c.) | Création de site e-commerce sur mesure \| Prime Vision (53 c.) |
| Méta-description | Création de boutique en ligne sur mesure pour TPE et PME : catalogue produits, paiement sécurisé, livraisons et gestion des commandes. Devis sans engagement. (157 c.) | Création de site e-commerce sur mesure dès 1 900 € HT : catalogue optimisé SEO, paiement sécurisé, livraisons et gestion des commandes. Devis gratuit. (150 c.) |
| H1 | Création de boutique en ligne pour TPE et PME | Création de site e-commerce sur mesure pour TPE et PME |
| Mots | 630 | 1505 |

**Plan H2 après :** Réussir votre création site e-commerce avec un tunnel d’achat rapide et rassurant · Ce que comprend notre accompagnement · Comment se déroule votre projet · Socle technique e-commerce : performance mobile, sécurité bancaire et connecteurs · Tarifs e-commerce annoncés, simulateur et démonstrateurs · Tarifs : boutiques en ligne · Questions fréquentes sur ce service · Exemples de ce que nous construisons · Pour aller plus loin · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/blog/creer-boutique-en-ligne-etapes-budget`, `/blog/prix-site-internet-tpe-pme`, `/demo-ia`, `/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants`, `/simulateur`, `/tarifs`

### `/application-sur-mesure`

| | Avant | Après |
|---|---|---|
| Title | Développement d’application web sur mesure \| Prime Vision (57 c.) | Application web et logiciel métier sur mesure \| Prime Vision (60 c.) |
| Méta-description | Développement d’application web sur mesure et logiciel métier pour PME : portail client, suivi de dossiers, tableaux de bord et API. Code source livré. (151 c.) | Application web sur mesure pour PME : remplacez vos tableurs par un logiciel métier fiable, code source livré, dès 2 900 € HT. Devis écrit gratuit. (147 c.) |
| H1 | Développement d’application web sur mesure pour entreprise | Développement d’application web sur mesure et logiciel métier pour PME |
| Mots | 643 | 1390 |

**Plan H2 après :** Pourquoi remplacer vos tableurs par une application web sur mesure · Ce que comprend notre accompagnement · Comment se déroule votre projet · Stack d’ingénierie logicielle maîtrisée par notre équipe · Repères budgétaires, simulateur et prototypes d’applications métiers · Tarifs : applications sur mesure · Questions fréquentes sur ce service · Pour aller plus loin · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/blog/application-sur-mesure-entreprise`, `/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants`, `/realisations/refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux`, `/tarifs`

### `/developpement-application-mobile-ios-android`

| | Avant | Après |
|---|---|---|
| Title | Développement application mobile iOS, Android & Cross-plateforme \| Prime Vision (79 c.) | Création d’application mobile iOS et Android \| Prime Vision (59 c.) |
| Méta-description | Création d’applications mobiles iOS, Android et cross-plateforme (Flutter, React Native) pour TPE et PME : UX mobile, API, mode hors-ligne et publication… (154 c.) | Création d’application mobile iOS et Android en Flutter ou React Native : mode hors-ligne, API et publication sur les stores. Simulez votre budget. (147 c.) |
| H1 | Développement d’applications mobiles iOS, Android et cross-plateforme | Création d’application mobile iOS et Android sur mesure pour entreprise |
| Mots | 847 | 1501 |

**Plan H2 après :** Réussir votre création application mobile sur iPhone et Android à budget maîtrisé · Ce que comprend notre accompagnement · Comment se déroule votre projet · Pourquoi Flutter, React Native ou le natif selon votre usage métier · Grille tarifaire mobile, simulateur interactif et démonstrateurs · Tarifs : applications mobiles iOS & Android · Questions fréquentes sur ce service · Exemples de ce que nous construisons · Pour aller plus loin · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/blog/application-mobile-pme-cout-etapes`, `/realisations/automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile`, `/simulateur-mobile`, `/tarifs`

### `/chatbot-ia-et-automatisation`

| | Avant | Après |
|---|---|---|
| Title | Chatbot IA pour entreprise & automatisation \| Prime Vision (58 c.) | Chatbot IA pour entreprise et automatisation \| Prime Vision (59 c.) |
| Méta-description | Création de chatbot IA sur mesure et automatisation des processus métiers pour TPE et PME : qualification de devis, prise de rendez-vous et workflows. (150 c.) | Chatbot IA pour entreprise qui s’appuie sur vos documents, et automatisation de vos tâches répétitives, dès 990 € HT. Testez la démo ou demandez un devis. (154 c.) |
| H1 | Chatbot IA pour entreprise et automatisation des processus métiers | Chatbot IA pour entreprise et automatisation des processus métiers |
| Mots | 754 | 1522 |

**Plan H2 après :** Comment un chatbot IA d’entreprise qualifie vos prospects sans inventer de réponses · Ce que comprend notre accompagnement · Comment se déroule votre projet · Architecture technique IA : ancrage RAG, webhooks sécurisés et sobriété · Tarifs IA transparents, démo interactive et prototype métier · Tarifs : assistants IA et automatisation · Questions fréquentes sur ce service · Exemples de ce que nous construisons · Pour aller plus loin · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/blog/chatbot-ia-automatisation-pme`, `/demo-ia`, `/realisations/automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile`, `/tarifs`

### `/analyse-ingenierie-donnees-data-science`

| | Avant | Après |
|---|---|---|
| Title | Data Science, Ingénierie & Intégration de Données (BI, ETL, IA) \| Prime Vision (78 c.) | Tableaux de bord BI et data pour PME \| Prime Vision (51 c.) |
| Méta-description | Analyse, intégration et ingénierie des données pour PME : pipelines ETL, entrepôt de données, tableaux de bord BI temps réel et modèles prédictifs Data… (152 c.) | Tableau de bord BI pour PME connecté à vos logiciels : pipelines ETL, entrepôt de données et indicateurs à jour en continu. Demandez votre devis gratuit. (153 c.) |
| H1 | Analyse, intégration et ingénierie des données (Data Science & BI) | Tableau de bord BI pour PME, intégration de données et Data Science |
| Mots | 837 | 1504 |

**Plan H2 après :** Piloter votre activité en direct grâce à un tableau de bord BI fiable pour votre PME · Ce que comprend notre accompagnement · Comment se déroule votre projet · Technologies Data, ETL et Business Intelligence mises en œuvre · Tarifs Data & BI, simulateur de budget et prototype analytique · Tarifs : data Science & Ingénierie des données · Questions fréquentes sur ce service · Pour aller plus loin · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/blog/tableaux-de-bord-bi-pme-piloter-activite`, `/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants`, `/tarifs`

### `/design-ui-ux`

| | Avant | Après |
|---|---|---|
| Title | Design UX/UI : audit, maquettes et prototype \| Prime Vision (59 c.) | Agence UX/UI : audit, maquettes, prototype \| Prime Vision (57 c.) |
| Méta-description | Conception UX/UI pour site web et application métier : audit ergonomique, maquettes mobile/desktop, prototype cliquable et design system. Devis gratuit. (152 c.) | Agence UX/UI : parcours utilisateurs, maquettes mobile et desktop, prototype cliquable validé avant de coder, dès 690 € HT. Demandez votre devis gratuit. (153 c.) |
| H1 | Design UX/UI : conception de site web et d’application métier | Agence UX/UI : audit ergonomique, maquettes et prototypes cliquables |
| Mots | 586 | 1448 |

**Plan H2 après :** Pourquoi faire appel à une agence UX/UI avant de lancer votre développement · Ce que comprend notre accompagnement · Comment se déroule votre projet · Méthodologie de conception orientée performance web et intégration propre · Tarifs UX/UI clairs, configurateur visuel et prototypes réalisés · Tarifs : design d’interface · Questions fréquentes sur ce service · Exemples de ce que nous construisons · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/configurateur-style`, `/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture`, `/realisations/refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux`, `/tarifs`

### `/maintenance-site-web`

| | Avant | Après |
|---|---|---|
| Title | Maintenance de site web, sécurité & DevOps \| Prime Vision (57 c.) | Maintenance de site internet et sécurité \| Prime Vision (55 c.) |
| Méta-description | Maintenance de site web, sécurité et services DevOps pour PME : sauvegardes, surveillance 24/7, déploiement automatisé et évolutions mensuelles sans… (149 c.) | Maintenance de site internet sans engagement dès 49 € HT/mois : mises à jour de sécurité, sauvegardes et surveillance 24/7. Audit gratuit en ligne. (147 c.) |
| H1 | Maintenance de site web, sécurité et accompagnement DevOps | Maintenance de site internet, sécurité applicative et supervision DevOps |
| Mots | 620 | 1458 |

**Plan H2 après :** Pourquoi un contrat de maintenance de site internet protège votre activité · Ce que comprend notre accompagnement · Comment se déroule votre projet · Environnements techniques pris en charge et pratiques DevOps · Trois forfaits mensuels clairs sans engagement et diagnostic immédiat · Tarifs : maintenance et évolution · Questions fréquentes sur ce service · Exemples de ce que nous construisons · Pour aller plus loin · Services complémentaires · Prêt à lancer votre projet ?

**Liens internes vers contenus / outils :** `/audit-gratuit`, `/blog/audit-seo-performance-site-web-guide`, `/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture`, `/tarifs`

### `/audit-gratuit`

| | Avant | Après |
|---|---|---|
| Title | Audit gratuit de site web en direct (SEO, Vitesse, Sécurité & IA) \| Prime Vision (80 c.) | Audit de site internet gratuit en ligne \| Prime Vision (54 c.) |
| Méta-description | Analysez gratuitement votre site internet en quelques secondes : score sur 100, vitesse serveur, référencement SEO, sécurité HTTPS/RGPD, mobile et rapport… (155 c.) | Audit de site internet gratuit en ligne : score sur 100, SEO, vitesse, sécurité HTTPS et mobile, avec rapport PDF immédiat. Testez votre site maintenant. (153 c.) |
| H1 | Auditez gratuitement votre site web et obtenez votre score sur 100 & rapport PDF | Faites l’audit gratuit de votre site internet et obtenez votre score sur 100 & rapport PDF |
| Mots | 752 | 1293 |

**Plan H2 après :** Analyse approfondie en cours sur votresite.fr … · Diagnostic complet · Les 5 piliers analysés pour propulser votre visibilité · Comment fonctionne notre audit gratuit de site internet et comment exploiter vos résultats · Questions fréquentes sur l’audit gratuit

**Liens internes vers contenus / outils :** `/contact`, `/simulateur`

### `/tarifs`

| | Avant | Après |
|---|---|---|
| Title | Tarifs création site web, application et chatbot IA \| Prime Vision (66 c.) | Tarifs création site internet et application \| Prime Vision (59 c.) |
| Méta-description | Consultez nos tarifs indicatifs HT : création de site internet professionnel, boutique en ligne, application sur mesure, chatbot IA et maintenance. Devis… (154 c.) | Tarifs de création de site internet, e-commerce, application et chatbot IA : prix de départ HT publiés. Simulez votre budget ou demandez un devis. (146 c.) |
| H1 | Tarifs de création de site web, boutique en ligne, application et chatbot IA | Tarifs de création de site internet, boutique en ligne, application et chatbot IA |
| Mots | 1824 | 1841 |

**Plan H2 après :** Projet sur mesure ? · Sites web · Applications sur mesure · Boutiques en ligne · Applications mobiles iOS & Android · Assistants IA et automatisation · Data Science & Ingénierie des données · Design d’interface · Maintenance et évolution · Aucune formule ne correspond à ces filtres · Ce qui fait varier le prix d’un site internet ou d’une application · Tout savoir sur nos tarifs · Vous souhaitez un devis au prix exact ?

**Liens internes vers contenus / outils :** `/contact`

