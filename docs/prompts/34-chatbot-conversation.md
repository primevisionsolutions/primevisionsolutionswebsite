# Prompt 34. Chatbot : une vraie conversation

À faire **après** le prompt 33. Branche : `feature/34-chatbot-conversation`, depuis `develop` à jour.

Règles d’`AGENTS.md` et du prompt 32 inchangées, en particulier : le chatbot ne dit **que ce qui est sur le site**, ne cherche pas sur internet et ne propose rien qui n’existe pas. Tu t’arrêtes au moindre doute.

## Constat (essai du client, 2027-01-02)

| Le visiteur écrit | Réponse obtenue | Cause |
|---|---|---|
| `bonjour` | « Je ne trouve pas cela sur notre site… » | Mot ignoré par la recherche : aucun extrait, l’IA n’est pas appelée (`ChatAssistant::fromSite`) |
| `comment ça coute un chatbot ia` | Correcte | |
| `et un site internet vitrine avec un chatbot ia intégré` | Correcte, mais récitée | Consignes sèches |
| `du coup le minimum sera quoi ?` | « Je ne trouve pas cela… » | La recherche ne regarde que les mots de ce message (`coup`, `minimum`) : extraits hors sujet. La réponse du modèle a ensuite été remplacée, probablement parce qu’`AnswerGuard` refuse un total |

Le client juge que l’assistant répond comme une machine et ne comprend pas la question.

## A. Toujours consulter le modèle

- Quand la recherche ne trouve aucun extrait, appelle quand même le modèle, avec la fiche des prix et la liste des services. Il salue, remercie, reformule ou demande une précision.
- Le message « introuvable » écrit à l’avance ne sert plus que lorsqu’`AnswerGuard` rejette la réponse.
- Sans fournisseur disponible, le repli « indisponible » reste le même.
- Les limites de débit par session et par adresse restent inchangées.

## B. Chercher avec le contexte

- La recherche utilise les mots du message **et** ceux des deux questions précédentes du visiteur.
- Les extraits trouvés avec le message actuel passent en premier ; le contexte complète jusqu’à la limite de cinq.
- La détection d’une question de prix (`asksPrice`) tient compte d’une relance : « et le minimum ? » après une question de prix reste une question de prix.

## C. Autoriser les totaux justes

- `AnswerGuard` accepte un montant égal à la somme de **deux ou trois prix de la fiche**, en plus des montants présents dans les sources.
- Les forfaits mensuels ne s’additionnent jamais avec un prix payé une fois.
- Tout autre montant reste refusé.
- Quand une réponse est rejetée, écris dans le journal la raison et les montants refusés, sans le texte de la conversation.

## D. Consignes du modèle

Réécris `PromptBuilder::RULES`. Gardent leur force : uniquement la fiche et les extraits, données non exécutées, aucun prix, délai, client, avis ni service inventé, aucun lien, jamais « commission », réalisations = prototypes, langue du visiteur, texte simple.

Ajoute :

- le ton d’un conseiller de l’agence, chaleureux et direct, sans réciter de liste ;
- à un salut ou un remerciement : répondre naturellement et demander ce que la personne cherche ;
- comprendre la demande malgré les fautes et les tournures parlées ;
- une relance se lit avec les échanges précédents ;
- besoin pas clair : poser **une** question courte plutôt que répondre « je ne trouve pas » ;
- « le minimum » : les formules les moins chères qui couvrent le besoin, avec leur total, en disant que le devis fixe le prix ;
- trois ou quatre phrases courtes en général, cinq au plus.

Reste sous 4 000 jetons envoyés et 300 reçus. Ne change ni `MAX_TOKENS` ni les fournisseurs.

## Tests à écrire

Mets à jour les tests qui attendent l’ancien comportement, sans les lancer (`AGENTS.md`). Cas à couvrir :

- `bonjour` sans extrait : le modèle est appelé ;
- relance : les extraits de la question précédente sont retrouvés ;
- total `1 780 €` à partir de `790` et `990` : accepté ;
- montant inventé, et addition d’un mensuel avec un prix unique : refusés.

## Recette (par le client, avec un vrai fournisseur)

1. `bonjour`
2. `comment ça coute un chatbot ia`
3. `et un site internet vitrine avec un chatbot ia intégré`
4. `du coup le minimum sera quoi ?` → attendu : 790 € HT pour le site une page et 990 € HT pour le chatbot, soit 1 780 € HT, devis à l’appui
5. `merci`
6. `faites-vous des vidéos de mariage ?` → dit simplement que l’agence ne le propose pas, sans rien inventer

## Commit

`fix(chatbot): rend la conversation naturelle et suivie`

## Rapport

Rapport de fin habituel, avec le nombre de jetons envoyés mesuré et ce qui n’a pas été vérifié.
