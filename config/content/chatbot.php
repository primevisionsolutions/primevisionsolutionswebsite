<?php

declare(strict_types=1);

$text = static fn (string $label, int $max, string $default): array => ['type' => 'text', 'label' => $label, 'max' => $max, 'default' => $default];
$long = static fn (string $label, string $default): array => ['type' => 'textarea', 'label' => $label, 'max' => 400, 'default' => $default];
$cards = static fn (array $default): array => [
    'type' => 'list', 'label' => 'Cartes de prix',
    'of' => ['nom' => $text('Nom', 60, ''), 'prix' => $text('Prix (repère [prix:…])', 60, '')],
    'default' => $default,
];
$links = static fn (array $default): array => [
    'type' => 'list', 'label' => 'Boutons vers des pages',
    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
    'default' => array_map(static fn (array $link): array => ['lien' => ['label' => $link[0], 'url' => $link[1]]], $default),
];
$answer = static fn (string $label, string $question, string $reply, array $cardList, array $linkList): array => [
    'label' => $label,
    'fields' => [
        'question' => $text('Question proposée', 60, $question),
        'reponse' => $long('Réponse écrite', $reply),
        'cartes' => $cards($cardList),
        'liens' => $links($linkList),
    ],
];
$card = static fn (string $name, string $price): array => ['nom' => $name, 'prix' => $price];

return [
    'page' => 'chatbot',
    'label' => 'Chatbot',
    'url' => '/',
    'sections' => [
        'fenetre' => [
            'label' => 'Bulle et fenêtre de discussion',
            'fields' => [
                'ouvrir' => $text('Bulle (lecteurs d’écran)', 60, 'Ouvrir l’assistant'),
                'invitation' => $text('Invitation à côté de la bulle', 60, 'Bonjour, une question ?'),
                'invitation_fermer' => $text('Fermer l’invitation (lecteurs d’écran)', 60, 'Fermer l’invitation'),
                'dialogue' => $text('Nom de la fenêtre (lecteurs d’écran)', 80, 'Assistant Prime Vision Solutions'),
                'titre' => $text('Titre de la fenêtre, sans le point', 40, 'Votre assistant'),
                'fermer' => $text('Fermer la fenêtre (lecteurs d’écran)', 60, 'Fermer l’assistant'),
                'etat_pret' => $text('État : au repos', 60, 'En ligne, à partir de ce site'),
                'etat_recherche' => $text('État : recherche', 60, 'Je cherche sur le site…'),
                'etat_reponse' => $text('État : réponse', 60, 'Je vous réponds…'),
                'bonjour' => $text('Phrase d’accueil', 80, 'Bonjour ! On commence par quoi ?'),
                'tuile_humain' => $text('Grande tuile : parler à l’équipe', 60, 'Parler à quelqu’un de l’équipe'),
                'ecrit' => $text('Saisie en cours (lecteurs d’écran)', 60, 'L’assistant écrit'),
                'champ' => $text('Champ (lecteurs d’écran)', 60, 'Votre question'),
                'champ_aide' => $text('Texte dans le champ', 60, 'Écrivez votre question'),
                'envoyer' => $text('Bouton envoyer (lecteurs d’écran)', 30, 'Envoyer'),
                'note' => $text('Mention sous le champ', 140, 'Réponses générées par une IA. N’écrivez aucune donnée sensible.'),
                'note_lien' => $text('Lien vers la confidentialité', 40, 'Confidentialité'),
            ],
        ],
        'prix' => $answer(
            'Question « Combien coûte un site ? »',
            'Combien coûte un site ?',
            'Le prix dépend du nombre de pages, des fonctions et des textes à créer. Voici nos formules pour un site web ; le devis fixe le prix avant de commencer.',
            [
                $card('Essentiel, une page', '[prix:web.essentiel] HT'),
                $card('Professionnel, jusqu’à 6 pages', '[prix:web.professionnel] HT'),
                $card('Sur mesure, avec fonctions', '[prix:web.sur-mesure] HT'),
            ],
            [['Voir tous les tarifs', '/tarifs'], ['Estimer mon budget', '/simulateur']],
        ),
        'boutique' => $answer(
            'Question « Je veux vendre en ligne »',
            'Je veux vendre en ligne',
            'Pour vendre en ligne, nous proposons trois formules. La « Complète » convient quand la vente devient une vraie activité.',
            [
                $card('Démarrage, jusqu’à 50 produits', '[prix:shop.demarrage] HT'),
                $card('Complète, catalogue illimité', '[prix:shop.complete] HT'),
                $card('Avancée, reliée à votre gestion', '[prix:shop.avancee] HT'),
            ],
            [['Voir la boutique en ligne', '/creation-boutique-en-ligne']],
        ),
        'choisir' => $answer(
            'Question « Quel service choisir ? »',
            'Quel service choisir ?',
            'Pour présenter votre activité et recevoir des demandes, je vous conseille de commencer par un site « Professionnel » : jusqu’à 6 pages, les textes écrits avec vous, en 3 à 4 semaines. Vendez-vous aussi en ligne ?',
            [],
            [['Comparer les formules', '/creation-site-web']],
        ),
        'suivi' => $answer(
            'Question « Et après la mise en ligne ? »',
            'Et après la mise en ligne ?',
            'Après la mise en ligne, le site peut être surveillé, sauvegardé et mis à jour, sans durée minimale.',
            [
                $card('Essentiel', '[prix:maint.essentiel] HT / mois'),
                $card('Équilibre', '[prix:maint.equilibre] HT / mois'),
                $card('Premium', '[prix:maint.premium] HT / mois'),
            ],
            [['Voir la maintenance', '/maintenance-site-web']],
        ),
        'messages' => [
            'label' => 'Messages de l’assistant',
            'fields' => [
                'bouton_humain' => $text('Question proposée : parler à l’équipe', 60, 'Parler à quelqu’un'),
                'humain' => $long('Réponse : parler à l’équipe', 'Avec plaisir. Laissez-nous vos coordonnées, l’équipe vous répond.'),
                'introuvable' => $long('Réponse introuvable sur le site', 'Je ne trouve pas cela sur notre site, je préfère donc ne rien inventer. Nous faisons des sites web, des boutiques en ligne, des applications, du design, des assistants IA, de l’analyse de données et de la maintenance. Voulez-vous poser la question à l’équipe ?'),
                'indisponible' => $long('Assistant indisponible', 'Je ne peux pas répondre pour le moment. Laissez-nous vos coordonnées, l’équipe vous répond.'),
                'limite' => $long('Trop de questions', 'Vous avez posé beaucoup de questions. Réessayez plus tard, ou laissez-nous vos coordonnées.'),
                'trop_longue' => $text('Question trop longue', 100, 'Votre question dépasse 500 caractères.'),
            ],
        ],
        'boutons' => [
            'label' => 'Boutons et prix',
            'fields' => [
                'devis' => $text('Ouvrir le formulaire', 40, 'Demander un devis'),
                'services' => ['type' => 'link', 'label' => 'Voir les services', 'max' => 40, 'default' => ['label' => 'Voir nos services', 'url' => '/services']],
                'boutique' => $text('Voir la page boutique', 40, 'Voir la boutique en ligne'),
                'maintenance' => $text('Voir la page maintenance', 40, 'Voir la maintenance'),
                'formules' => $text('Voir les formules d’un autre service', 40, 'Comparer les formules'),
                'ht' => $text('Suffixe des prix', 20, 'HT'),
                'par_mois' => $text('Suffixe des forfaits', 20, '/ mois'),
            ],
        ],
        'formulaire' => [
            'label' => 'Formulaire de la fenêtre',
            'fields' => [
                'erreur_champs' => $text('Champs incomplets', 100, 'Indiquez votre nom, un e-mail valide et votre demande.'),
                'erreur_consentement' => $text('Case non cochée', 100, 'Cochez la case pour être recontacté.'),
                'nom' => $text('Libellé : nom', 40, 'Votre nom'),
                'email' => $text('Libellé : e-mail', 40, 'Votre e-mail'),
                'demande' => $text('Libellé : demande', 40, 'Votre demande'),
                'consentement' => $text('Case de consentement', 140, 'J’accepte que ces informations servent à me recontacter.'),
                'bouton' => $text('Bouton', 40, 'Envoyer à l’équipe'),
                'envoye_titre' => $text('Confirmation : titre, sans le point', 40, 'C’est envoyé'),
                'envoye_texte' => $text('Confirmation : texte', 100, 'L’équipe vous répond par e-mail.'),
            ],
        ],
    ],
];
