# 1. Analyse technique du site actuel

Source : code du dépôt, commit `6c74cf6` du 13 novembre 2026, copié en lecture seule dans `reference/site-actuel/`.
Le code a été lu, pas exécuté. La base de données de production n’a pas été consultée.

## En bref

Le site actuel est sérieux sur la sécurité, mais son code est difficile à faire évoluer. On garde ses adresses et ses règles métier. On réécrit tout le reste.

| Sujet | Constat | Conséquence pour la refonte |
|---|---|---|
| Taille | 353 fichiers, environ 34 700 lignes de PHP | Découper par fonctionnalité |
| Structure | PHP procédural, sans framework, sans Composer, variables globales | PHP natif organisé en classes : noyau, injection de dépendances, classes à rôle unique |
| Pages | Chaque fichier mélange contrôle du formulaire, requêtes, e-mails et HTML | Contrôleur, service, gabarit et accès aux données séparés |
| Très gros fichiers | `careers.php` 1 626 lignes, `site-audit.php` 1 457, `i18n.php` 1 229, `simulator.php` 859, `chatbot-rag.php` 782 | Une responsabilité par classe |
| Données | Mélange de MySQL, de JSON et de fichiers PHP | Une seule base, un schéma versionné par migrations |
| Tables | Créées par le site pendant son exécution | Migrations explicites, jamais de création automatique |
| Langues | Textes français, anglais et italiens répétés dans le code | Un moteur de contenu, modifiable depuis le dashboard |
| Formulaires | Quatre traitements presque identiques pour les demandes | Un seul service de demande, plusieurs sources |
| E-mails | Fonction `mail()` de PHP | PHPMailer par SMTP, modèles d’e-mail |
| Tests | Aucun | Phase de tests complète, après le développement |

## Ce qui est bien fait et doit être conservé

- Politique de sécurité du contenu (CSP) avec jeton unique, HSTS, en-têtes de protection.
- Requêtes préparées, jetons CSRF, limitation du nombre d’envois.
- Double authentification du dashboard et protection contre la réutilisation d’un code.
- Contrôle réel des CV et des images : type, signature du fichier, taille. CV rangés hors du dossier public.
- Audit de site protégé contre les adresses internes (SSRF).
- Double confirmation de la newsletter.
- Plan du site, adresses canoniques, langues proposées à Google seulement si elles sont prêtes.
- Journal des actions du dashboard.
- Uniquement des cookies nécessaires, aucune mesure d’audience.

## Adresses à conserver

| Type | Adresses |
|---|---|
| Principales | `/`, `/services`, `/tarifs`, `/realisations`, `/blog`, `/carrieres`, `/contact`, `/about` |
| Services | `/creation-site-web`, `/creation-boutique-en-ligne`, `/application-sur-mesure`, `/developpement-application-mobile-ios-android`, `/chatbot-ia-et-automatisation`, `/analyse-ingenierie-donnees-data-science`, `/design-ui-ux`, `/maintenance-site-web` |
| Outils | `/audit-gratuit`, `/simulateur`, `/simulateur-mobile`, `/configurateur-style`, `/demo-ia` |
| Légales | `/mentions-legales`, `/confidentialite` |
| Détail | `/blog/{slug}`, `/realisations/{slug}`, `/carrieres/{slug}`, `/equipe/{slug}`, `/{slug}` |
| Pages ajoutées | `/agence-web-paris`, `/chatbot-ia-garage-automobile`, `/creation-site-internet-architecte`, `/creation-site-internet-restaurant`, `/logiciel-sur-mesure-cabinet-medical` |
| Envois | `/simulateur-lead`, `/simulateur-pdf`, `/audit-run`, `/audit-pdf`, `/audit-lead`, `/atelier-lead`, `/chatbot-lead`, `/chatbot-ask`, `/newsletter` |
| Technique | `/sitemap.xml`, `/robots.txt`, `/site.webmanifest`, `/.well-known/security.txt`, `/admin` |
| Redirections 301 | `/carriere` → `/carrieres`, `/index.php` → `/`, barre finale retirée, `www` et `http` → `https://primevisionsolutions.fr` |

Langues : `?lang=fr|en|it`, mémorisée dans le cookie `pv_lang`. Français par défaut.

## Risques à traiter

1. **Référencement.** Une adresse oubliée fait perdre du trafic. Le dépôt contient 14 articles, les maquettes en montrent 10 : le sort des 4 autres est à décider (voir `QUESTIONS.md`).
2. **Pages sans maquette.** Neuf adresses ou écrans existent aujourd’hui sans maquette validée. Elles sont listées dans `QUESTIONS.md`.
3. **Traductions.** Les nouveaux textes n’existent qu’en français.
4. **Hébergement.** PHP 8.5 doit être confirmé sur l’offre IONOS utilisée.
5. **Données.** Demandes, candidatures et abonnés devront être repris depuis la base actuelle, qui contient des données personnelles.
