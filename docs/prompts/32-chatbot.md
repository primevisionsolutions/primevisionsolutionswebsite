# Prompt 32. Chatbot IA, après la mise en ligne

> **Plus tard.** À lancer seulement sur demande du client. Il fixe la place du chatbot, pas encore son contenu.

## Déjà en place

`ChatbotInterface`, `DisabledChatbot`, adresses `/chatbot-ask` et `/chatbot-lead`, source `chatbot`, emplacement `chatbot` du gabarit.

## À décider avant de commencer

1. Fournisseur d’IA, coût mensuel accepté, pays d’hébergement des données.
2. Maquette de la fenêtre de discussion.
3. Sources autorisées : pages, prix, questions fréquentes.
4. Durée de conservation des conversations.
5. Transfert à une personne : quand, et par quel moyen.

## Cadre technique prévu

- Une nouvelle classe implémente `ChatbotInterface`. Les pages existantes ne changent pas.
- Clé d’accès dans l’environnement, appels par le serveur seulement.
- Réponses tirées des contenus publiés, lus par `ContentReaderInterface` et `PriceProviderInterface`. Sans réponse trouvée, il le dit et propose de contacter l’agence.
- Il n’annonce jamais un prix absent du catalogue et ne parle jamais de commission.
- Le texte du visiteur et celui des pages sont des données, jamais des ordres.
- Limites actuelles : 4 demandes de contact par session et 8 par IP, par heure. Limite des questions et budget quotidien à fixer.
- Le visiteur sait qu’il parle à une IA. Mention ajoutée à la page de confidentialité.
- Modules prévus : `src/Chatbot/Service/`, `Entity/Conversation.php`, `Entity/Message.php`, un écran de lecture dans le dashboard.
- En cas de panne du fournisseur, le site continue et la fenêtre propose le formulaire.
