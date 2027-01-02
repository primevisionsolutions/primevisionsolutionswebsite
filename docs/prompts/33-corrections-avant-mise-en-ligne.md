# Prompt 33. Corrections avant la mise en ligne

À faire **avant** le prompt 31. Branche : `feature/33-corrections`, depuis `develop` à jour.

Origine : audit du 2027-01-02 sur `develop` (`da8ee60`). Aucune faille grave trouvée ; les points ci-dessous empêchent la mise en ligne.

Règles d’`AGENTS.md` inchangées : un commit par partie finie, aucun texte inventé, aucun `git push`, tu t’arrêtes au moindre doute.

## A. Liens vers des articles en brouillon (404)

Sept articles non publiés sont liés depuis huit pages publiques : `/audit-gratuit`, `/creation-site-web`, `/application-sur-mesure`, `/developpement-application-mobile-ios-android`, `/chatbot-ia-et-automatisation`, `/analyse-ingenierie-donnees-data-science`, `/design-ui-ux`, `/maintenance-site-web`.

Articles : `agence-web-paris-choisir-son-agence`, `audit-seo-performance-site-web-guide`, `application-sur-mesure-entreprise`, `application-mobile-pme-cout-etapes`, `chatbot-ia-automatisation-pme`, `tableaux-de-bord-bi-pme-piloter-activite`, `design-ui-ux-site-application`.

À faire :

- un lien vers un article ne s’affiche que si cet article est **publié** dans la langue affichée. Il revient tout seul à la publication, sans toucher au code ;
- la règle vaut partout où un lien d’article peut apparaître : pages de service, audit, réalisations, articles liés, chatbot. Vérifie aussi les liens saisis dans le dashboard (`config/content/*.php`, type `link`) ;
- s’il ne reste aucun article dans un bloc, le bloc entier disparaît, titre compris ;
- la mise en page reste juste avec un seul article au lieu de deux ou trois ;
- ne publie aucun brouillon et n’écris le texte d’aucun article.

Fichiers de départ : `src/Catalog/Service/ServicePages.php`, `config/content/service-*.php`.

Commit : `fix(blog): masque les liens vers les articles non publiés`.

## B. Neuf anciennes adresses en 404 (Q16 et B4)

**Pose la question au client avant de coder cette partie**, et note sa réponse dans `docs/QUESTIONS.md`.

Pour chaque adresse, deux choix : **redirection 301** vers la page proposée, ou **page à rédiger**, avec un texte que le client fournit ou valide. Les anciens textes ne sont pas repris.

| Ancienne adresse | Redirection proposée |
|---|---|
| `/agence-web-paris` | `/creation-site-web` |
| `/creation-site-internet-architecte` | `/creation-site-web` |
| `/creation-site-internet-restaurant` | `/creation-site-web` |
| `/chatbot-ia-garage-automobile` | `/chatbot-ia-et-automatisation` |
| `/logiciel-sur-mesure-cabinet-medical` | `/application-sur-mesure` |
| `/blog/combien-coute-chatbot-ia-pme` | `/chatbot-ia-et-automatisation` |
| `/blog/flutter-ou-react-native-application-mobile` | `/developpement-application-mobile-ios-android` |
| `/blog/site-vitrine-ou-site-ecommerce` | `/creation-boutique-en-ligne` |
| `/blog/wordpress-ou-site-sur-mesure-pme` | `/creation-site-web` |

- Les redirections passent par le mécanisme existant (`src/Seo/`), installées par une commande ou une migration rejouable sans doublon, et restent modifiables depuis le dashboard.
- Vérifie qu’aucune de ces adresses ne figure dans le plan du site.
- Si une page est créée plus tard à l’une de ces adresses, la redirection doit pouvoir être retirée.

Commit : `fix(seo): redirige les anciennes adresses absentes`.

## C. Petits défauts

1. Les réponses portent `X-Powered-By` avec la version de PHP : retire cet en-tête.
2. Les tests laissent de faux CV dans `var/storage/cv` : ils doivent écrire dans un dossier temporaire, ou nettoyer derrière eux. Ne supprime pas les fichiers déjà présents sans l’accord du client.

Commit : `fix: masque la version de PHP et isole les fichiers des tests`.

## D. Configuration de production

Complète la description prévue par le prompt 31 (`docs/MISE-EN-LIGNE.md`) avec, **noms de variables seulement**, relevés dans `config/` :

- `APP_ENV=production`, `APP_URL` en `https` ;
- les clés secrètes, chacune différente de celle du poste local ;
- SMTP ;
- **les clés Turnstile : sans elles, aucun formulaire ne part et la connexion au dashboard est refusée** ;
- domaine pointé sur `public/`.

Ajoute la liste des contrôles après la bascule : `/.env.local`, `/.env`, `/composer.json` et `/var/` répondent 404 ; redirection vers `https` ; les neuf adresses du point B ; un envoi du formulaire de contact avec e-mail reçu ; connexion au dashboard ; chatbot désactivé tant qu’aucun fournisseur n’a été essayé.

Commit : `docs: complète la configuration de production`.

## Hors périmètre

Ne touche pas aux contrastes, à Q17, aux durées de conservation (C15) ni au chatbot : le client n’a pas tranché.

## Rapport

Rapport de fin habituel. Indique, pour chaque partie, ce qui a été vérifié et ce qui ne l’a pas été.
