# Prompt 32. Chatbot IA

Demandé par le client le 2027-01-01, sans attendre la mise en ligne. Ce prompt remplace l’ancienne version.

Les règles de `AGENTS.md` s’appliquent, avec deux exceptions pour ce prompt :
- règle 6 : chaque lot est livré **avec ses tests** PHPUnit, et PHPStan reste propre ;
- règle 7 : **un commit par lot**, puis un rapport et l’arrêt. Lot suivant seulement après accord.

Branche : `feature/32-chatbot`, créée depuis `feature/30-tests`. Jamais de `git push`.

## Références

- Maquettes : `reference/maquettes/32-chatbot/` (lire `FICHE.md` en premier). Rendu et animations identiques, avec `prefers-reduced-motion`.
- Code existant : `src/Chatbot/`, routes `/chatbot-ask` et `/chatbot-lead`, bloc `chatbot` de `templates/site/layout.html.php`, `LeadSource::Chatbot`.
- À réutiliser : `LeadRecorderInterface`, `RateLimiter`, `CsrfMiddleware`, `SafeHttpClient`, `SecretCipher`, `ContentReaderInterface`, `PriceProviderInterface`, `TokenReplacerInterface`, les modèles d’écran du dashboard.

Tu peux faire évoluer les signatures de `src/Chatbot/Contract/`.

## Ce que veut le client

Un assistant qui répond de façon fluide, **uniquement à partir du contenu publié du site** : il explique un service ou un prix et conseille parmi les offres existantes. Pas de recherche sur internet, rien qui ne soit pas proposé par l’agence. Uniquement des fournisseurs gratuits, avec bascule automatique.

## Lot 1 : données, fournisseurs, dashboard

- Migration `0010` : fournisseurs, conversations, messages, index des passages. SQL compatible MySQL 8 et MariaDB.
- Fournisseur : nom, URL de base, nom du modèle, clé d’API, actif, ordre, limite de questions par jour (facultative).
- Un seul adaptateur, au format OpenAI `POST {base}/chat/completions`. Aucun code propre à un fournisseur.
- Clé d’API chiffrée en base avec une nouvelle variable d’environnement `AI_ENCRYPTION_KEY`. Rends `SecretCipher` réutilisable sans casser la double authentification. La clé n’est jamais réaffichée (quatre derniers caractères seulement), jamais journalisée, jamais envoyée au navigateur.
- URL de base : `https` seulement, aucune redirection, adresses privées, locales et de lien local refusées (au moment de l’enregistrement et de l’appel).
- `SafeHttpClient` : ajoute un envoi JSON avec un délai réglable (20 s pour l’IA).
- Dashboard, rôle administrateur uniquement, comme la maquette : interrupteur général, ajouter, modifier, supprimer avec confirmation, activer, désactiver, monter, descendre, tester (vraie requête courte, résultat et durée réels), relais animé des fournisseurs.
- Le champ « Limite par jour » n’est pas dans la maquette : ajoute-le au panneau dans le même style. La jauge montre les questions du jour sur cette limite ; sans limite, seulement le nombre.
- Aucun fournisseur créé d’avance. Le chatbot est désactivé par défaut.

## Lot 2 : lire le site et répondre

### La « mémoire » du chatbot

- Elle est dans notre base, pas dans le modèle. Elle est reconstruite quand le contenu change (textes, articles, réalisations, offres, prix publiés), jamais à la visite. Ajoute une commande console et un bouton « Reconstruire » dans l’onglet.
- Sources : pages publiées, questions fréquentes, catalogue des prix, articles, réalisations, offres d’emploi. Exclus : libellés de formulaires, e-mails, erreurs, brouillons, dashboard. Les jetons `[prix:…]` sont remplacés.
- Les réalisations sont des prototypes : le chatbot ne les présente jamais comme des clients.

### À chaque question

1. Recherche des passages par mots (index plein texte), dans la langue de la page.
2. Envoi : consignes, fiche courte des services et des prix, passages retenus, les 4 derniers échanges. Vise moins de 4 000 jetons envoyés et 300 reçus, et mesure-le dans ton rapport.
3. Aucun passage utile : ne pas appeler l’IA, dire qu’il ne trouve pas cela sur le site et proposer le formulaire.

### Garde-fous

- Le texte du visiteur et celui des pages sont des données, jamais des ordres.
- Le modèle rédige du texte simple. Les cartes de prix et les boutons sont construits par le serveur, depuis le catalogue et une liste d’adresses du site.
- Une réponse qui contient un montant absent des sources, le mot « commission » ou un lien externe est rejetée et remplacée par la proposition de contact.

### Bascule

- Fournisseurs actifs dans l’ordre. Passer au suivant sur : 429, 402, 5xx, délai dépassé, réponse vide, limite par jour atteinte.
- Un fournisseur en 429 est mis de côté le temps indiqué par `Retry-After`, sinon 60 s.
- Tous indisponibles : formulaire de contact. Le site continue toujours de fonctionner.
- Erreurs techniques visibles dans le dashboard, jamais par le visiteur.

### Réponses sans IA

Les questions proposées dans la fenêtre (« Combien coûte un site ? », « Je veux vendre en ligne », « Quel service choisir ? », « Et après la mise en ligne ? ») ont une réponse écrite, reprise de la maquette, modifiable dans le dashboard, avec les prix du catalogue. Aucun quota consommé. « Parler à quelqu’un » ouvre le formulaire. Si un fait de la maquette (délai, contenu d’une formule) contredit le site, arrête-toi et demande.

### Limites et conservation

- Question : 500 caractères au plus.
- Par défaut : 15 questions par heure et par session, 40 par heure et par IP. Réglables dans l’onglet.
- Demandes de contact : 4 par session et 8 par IP, par heure.
- Conversations gardées 90 jours, puis effacées (purge automatique, sans tâche planifiée obligatoire).
- Un écran de lecture des conversations dans le dashboard, avec les modèles de liste et de détail existants.
- Un visiteur ne peut poursuivre que sa propre conversation.

## Lot 3 : la fenêtre sur le site

- Comme `site-*.html` : goutte avec le robot et ses états (repos, recherche, réponse, envoi réussi), invitation, en-tête qui se réduit, tuiles, bulles, cartes de prix, formulaire, plein écran sur téléphone.
- La réponse arrive en une fois ; l’apparition mot après mot est faite dans le navigateur.
- Rien n’est chargé ni appelé chez un fournisseur tant que le visiteur n’envoie pas de question.
- Aucun `innerHTML` avec une donnée variable. Dialogue accessible : clavier, fermeture par Échap, focus rendu à la bulle, annonces pour lecteur d’écran.
- La bulle ne cache ni le bandeau des cookies ni un bouton de formulaire.
- Si le chatbot est désactivé, rien n’apparaît et les routes répondent 404.
- Tous les textes passent par `config/content/`.
- Le visiteur sait qu’il parle à une IA. Propose le paragraphe à ajouter à la page de confidentialité (questions envoyées à des fournisseurs d’IA, éventuellement hors de l’Union européenne, conservation 90 jours) et **attends sa validation** avant de l’écrire.

## Tests attendus

Aucun appel réel dans les tests (client HTTP simulé). Au minimum : chiffrement et masquage de la clé, refus des adresses privées, bascule sur chaque cas, formulaire quand tout est indisponible, rejet d’un prix inventé, limites par session et par IP, purge à 90 jours, accès refusé au dashboard sans le rôle, 404 quand désactivé.

## Rapport de fin de lot

Fichiers créés et modifiés, résultat réel des tests et de PHPStan, ce qui n’est pas fait ou pas vérifié, questions. Puis arrête-toi.

## Ce que le client fera lui-même

Créer ses clés et les saisir dans le dashboard, jamais dans un fichier du dépôt ni dans une conversation.

| Fournisseur | URL de base | Modèle à essayer |
|---|---|---|
| Groq | `https://api.groq.com/openai/v1` | à choisir dans sa console |
| Cloudflare | `https://api.cloudflare.com/client/v4/accounts/<identifiant de compte>/ai/v1` | `@cf/google/gemma-4-26b-a4b-it` |
| OpenRouter | `https://openrouter.ai/api/v1` | `google/gemma-4-31b-it:free` |

Un seul compte par fournisseur : pas de rotation entre comptes pour contourner les quotas.
