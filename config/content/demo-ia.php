<?php

declare(strict_types=1);

return [
    'page' => 'demo-ia',
    'label' => 'Démonstration IA',
    'url' => '/demo-ia',
    'sections' => [
        'referencement' => [
            'label' => 'Référencement Google',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre Google', 'max' => 90, 'default' => 'Démo chatbot IA : essayez un assistant métier'],
                'description' => ['type' => 'textarea', 'label' => 'Description Google', 'max' => 220, 'default' => 'Démo chatbot IA : choisissez un métier, échangez avec un assistant métier et découvrez la fiche reçue par l’entreprise. Essai gratuit sans inscription.'],
            ],
        ],
        'ouverture' => [
            'label' => 'Ouverture',
            'fields' => [
                'fil_accueil' => ['type' => 'text', 'label' => 'Fil d’Ariane : accueil', 'max' => 30, 'default' => 'Accueil'],
                'fil_courant' => ['type' => 'text', 'label' => 'Fil d’Ariane : page courante', 'max' => 40, 'default' => 'Démonstration IA'],
                'titre' => ['type' => 'text', 'label' => 'Titre principal', 'max' => 90, 'default' => 'Discutez avec un assistant'],
                'introduction' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 220, 'default' => 'Choisissez un métier, puis répondez comme un client. La fiche de l’entreprise se remplit en même temps.'],
            ],
        ],
        'demonstration' => [
            'label' => 'Téléphone et fiche',
            'fields' => [
                'choix' => ['type' => 'text', 'label' => 'Nom du choix de métier', 'max' => 60, 'default' => 'Choisir un métier'],
                'etat' => ['type' => 'text', 'label' => 'Téléphone : état de l’assistant', 'max' => 40, 'default' => 'Assistant en ligne'],
                'saisie_label' => ['type' => 'text', 'label' => 'Téléphone : nom du champ', 'max' => 60, 'default' => 'Votre réponse'],
                'saisie_exemple' => ['type' => 'text', 'label' => 'Téléphone : indication du champ', 'max' => 60, 'default' => 'Ou écrivez votre réponse'],
                'envoyer' => ['type' => 'text', 'label' => 'Téléphone : bouton d’envoi', 'max' => 30, 'default' => 'Envoyer'],
                'ecrit' => ['type' => 'text', 'label' => 'Téléphone : assistant en train d’écrire', 'max' => 60, 'default' => 'L’assistant écrit'],
                'recommencer' => ['type' => 'text', 'label' => 'Bouton recommencer', 'max' => 40, 'default' => 'Recommencer'],
                'fiche_titre' => ['type' => 'text', 'label' => 'Fiche : titre', 'max' => 60, 'default' => 'Ce que reçoit l’entreprise'],
                'fiche_attente' => ['type' => 'text', 'label' => 'Fiche : réponse attendue', 'max' => 40, 'default' => 'En attente'],
                'fiche_suite' => ['type' => 'text', 'label' => 'Fiche : titre de la suite', 'max' => 40, 'default' => 'À faire ensuite'],
                'fiche_suite_attente' => ['type' => 'text', 'label' => 'Fiche : suite en attente', 'max' => 90, 'default' => 'La suite s’affiche après la dernière réponse.'],
                'mention' => ['type' => 'textarea', 'label' => 'Mention sous la démonstration', 'max' => 200, 'default' => 'Entreprises fictives. Les questions et les réponses de l’assistant sont écrites à l’avance.'],
                'sans_script' => ['type' => 'textarea', 'label' => 'Message sans JavaScript', 'max' => 200, 'default' => 'Activez JavaScript pour discuter avec l’assistant, ou écrivez-nous plus bas.'],
            ],
        ],
        'metier_batiment' => [
            'label' => 'Métier : artisan du bâtiment',
            'fields' => [
                'nom' => ['type' => 'text', 'label' => 'Nom du métier', 'max' => 40, 'default' => 'Artisan du bâtiment'],
                'entreprise' => ['type' => 'text', 'label' => 'Entreprise fictive', 'max' => 40, 'default' => 'Atelier Horizon'],
                'initiales' => ['type' => 'text', 'label' => 'Initiales', 'max' => 3, 'default' => 'AH'],
                'accueil' => ['type' => 'textarea', 'label' => 'Message d’accueil', 'max' => 200, 'default' => 'Bonjour, je suis l’assistant d’Atelier Horizon. Quatre questions, et nous vous rappelons.'],
                'questions' => [
                    'type' => 'list', 'label' => 'Questions de l’assistant',
                    'of' => [
                        'fiche' => ['type' => 'text', 'label' => 'Nom dans la fiche', 'max' => 30],
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 120],
                        'reponse_1' => ['type' => 'text', 'label' => 'Réponse 1', 'max' => 40],
                        'reponse_2' => ['type' => 'text', 'label' => 'Réponse 2', 'max' => 40],
                        'reponse_3' => ['type' => 'text', 'label' => 'Réponse 3', 'max' => 40],
                    ],
                    'default' => [
                        ['fiche' => 'Travaux', 'question' => "Quels travaux prévoyez-vous\u{00A0}?", 'reponse_1' => 'Une salle de bain', 'reponse_2' => 'Une cuisine', 'reponse_3' => 'Une rénovation complète'],
                        ['fiche' => 'Surface', 'question' => "Quelle surface est concernée\u{00A0}?", 'reponse_1' => "Moins de 10\u{00A0}m²", 'reponse_2' => "De 10 à 40\u{00A0}m²", 'reponse_3' => "Plus de 40\u{00A0}m²"],
                        ['fiche' => 'Lieu', 'question' => "Où se trouve le chantier\u{00A0}?", 'reponse_1' => 'À Paris', 'reponse_2' => 'En petite couronne', 'reponse_3' => 'Plus loin'],
                        ['fiche' => 'Début souhaité', 'question' => "Quand voulez-vous commencer\u{00A0}?", 'reponse_1' => 'Dès que possible', 'reponse_2' => 'Dans deux ou trois mois', 'reponse_3' => 'Je me renseigne'],
                    ],
                ],
                'fin' => ['type' => 'textarea', 'label' => 'Dernier message', 'max' => 200, 'default' => 'Merci, votre demande est complète. L’équipe vous rappelle pour fixer une visite.'],
                'suite' => ['type' => 'text', 'label' => 'Fiche : suite à donner', 'max' => 120, 'default' => 'Rappeler le client et proposer une visite du chantier.'],
            ],
        ],
        'metier_cabinet' => [
            'label' => 'Métier : cabinet de conseil',
            'fields' => [
                'nom' => ['type' => 'text', 'label' => 'Nom du métier', 'max' => 40, 'default' => 'Cabinet de conseil'],
                'entreprise' => ['type' => 'text', 'label' => 'Entreprise fictive', 'max' => 40, 'default' => 'Cabinet Valmont'],
                'initiales' => ['type' => 'text', 'label' => 'Initiales', 'max' => 3, 'default' => 'CV'],
                'accueil' => ['type' => 'textarea', 'label' => 'Message d’accueil', 'max' => 200, 'default' => 'Bonjour, vous êtes au Cabinet Valmont. Je prépare votre premier rendez-vous.'],
                'questions' => [
                    'type' => 'list', 'label' => 'Questions de l’assistant',
                    'of' => [
                        'fiche' => ['type' => 'text', 'label' => 'Nom dans la fiche', 'max' => 30],
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 120],
                        'reponse_1' => ['type' => 'text', 'label' => 'Réponse 1', 'max' => 40],
                        'reponse_2' => ['type' => 'text', 'label' => 'Réponse 2', 'max' => 40],
                        'reponse_3' => ['type' => 'text', 'label' => 'Réponse 3', 'max' => 40],
                    ],
                    'default' => [
                        ['fiche' => 'Sujet', 'question' => "De quoi souhaitez-vous parler\u{00A0}?", 'reponse_1' => 'D’un contrat', 'reponse_2' => 'De la création d’une société', 'reponse_3' => 'D’un désaccord'],
                        ['fiche' => 'Profil', 'question' => "Vous nous écrivez en tant que\u{00A0}?", 'reponse_1' => 'Chef d’entreprise', 'reponse_2' => 'Futur créateur', 'reponse_3' => 'Particulier'],
                        ['fiche' => 'Échéance', 'question' => "Y a-t-il une date à respecter\u{00A0}?", 'reponse_1' => 'Oui, sous 15 jours', 'reponse_2' => 'Ce trimestre', 'reponse_3' => 'Non, rien d’urgent'],
                        ['fiche' => 'Rendez-vous', 'question' => "Quel créneau vous convient\u{00A0}?", 'reponse_1' => "Mardi à 10\u{00A0}h\u{00A0}30", 'reponse_2' => "Jeudi à 14\u{00A0}h\u{00A0}30", 'reponse_3' => "Vendredi à 16\u{00A0}h"],
                    ],
                ],
                'fin' => ['type' => 'textarea', 'label' => 'Dernier message', 'max' => 200, 'default' => 'C’est noté. Le cabinet vous confirme ce rendez-vous par e-mail.'],
                'suite' => ['type' => 'text', 'label' => 'Fiche : suite à donner', 'max' => 120, 'default' => 'Confirmer le créneau et demander les documents utiles.'],
            ],
        ],
        'metier_boutique' => [
            'label' => 'Métier : boutique en ligne',
            'fields' => [
                'nom' => ['type' => 'text', 'label' => 'Nom du métier', 'max' => 40, 'default' => 'Boutique en ligne'],
                'entreprise' => ['type' => 'text', 'label' => 'Entreprise fictive', 'max' => 40, 'default' => 'Maison Lumière'],
                'initiales' => ['type' => 'text', 'label' => 'Initiales', 'max' => 3, 'default' => 'ML'],
                'accueil' => ['type' => 'textarea', 'label' => 'Message d’accueil', 'max' => 200, 'default' => 'Bienvenue chez Maison Lumière. Je vous aide à trouver le bon luminaire.'],
                'questions' => [
                    'type' => 'list', 'label' => 'Questions de l’assistant',
                    'of' => [
                        'fiche' => ['type' => 'text', 'label' => 'Nom dans la fiche', 'max' => 30],
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 120],
                        'reponse_1' => ['type' => 'text', 'label' => 'Réponse 1', 'max' => 40],
                        'reponse_2' => ['type' => 'text', 'label' => 'Réponse 2', 'max' => 40],
                        'reponse_3' => ['type' => 'text', 'label' => 'Réponse 3', 'max' => 40],
                    ],
                    'default' => [
                        ['fiche' => 'Recherche', 'question' => "Que cherchez-vous\u{00A0}?", 'reponse_1' => 'Une suspension', 'reponse_2' => 'Une lampe à poser', 'reponse_3' => 'Une applique'],
                        ['fiche' => 'Pièce', 'question' => "Pour quelle pièce\u{00A0}?", 'reponse_1' => 'Le salon', 'reponse_2' => 'La chambre', 'reponse_3' => 'Le bureau'],
                        ['fiche' => 'Finition', 'question' => "Quelle finition préférez-vous\u{00A0}?", 'reponse_1' => 'Laiton', 'reponse_2' => 'Noir mat', 'reponse_3' => 'Verre opale'],
                        ['fiche' => 'Budget', 'question' => "Quel est votre budget\u{00A0}?", 'reponse_1' => "Moins de 100\u{00A0}€", 'reponse_2' => "De 100 à 200\u{00A0}€", 'reponse_3' => "Plus de 200\u{00A0}€"],
                    ],
                ],
                'fin' => ['type' => 'textarea', 'label' => 'Dernier message', 'max' => 200, 'default' => 'Merci. Je vous prépare une sélection qui correspond à vos réponses.'],
                'suite' => ['type' => 'text', 'label' => 'Fiche : suite à donner', 'max' => 120, 'default' => 'Envoyer la sélection et proposer un conseil par téléphone.'],
            ],
        ],
        'metier_entreprises' => [
            'label' => 'Métier : services aux entreprises',
            'fields' => [
                'nom' => ['type' => 'text', 'label' => 'Nom du métier', 'max' => 40, 'default' => 'Services aux entreprises'],
                'entreprise' => ['type' => 'text', 'label' => 'Entreprise fictive', 'max' => 40, 'default' => 'NexaPro'],
                'initiales' => ['type' => 'text', 'label' => 'Initiales', 'max' => 3, 'default' => 'NP'],
                'accueil' => ['type' => 'textarea', 'label' => 'Message d’accueil', 'max' => 200, 'default' => 'Bonjour, je suis l’assistant de NexaPro. Précisons votre besoin ensemble.'],
                'questions' => [
                    'type' => 'list', 'label' => 'Questions de l’assistant',
                    'of' => [
                        'fiche' => ['type' => 'text', 'label' => 'Nom dans la fiche', 'max' => 30],
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 120],
                        'reponse_1' => ['type' => 'text', 'label' => 'Réponse 1', 'max' => 40],
                        'reponse_2' => ['type' => 'text', 'label' => 'Réponse 2', 'max' => 40],
                        'reponse_3' => ['type' => 'text', 'label' => 'Réponse 3', 'max' => 40],
                    ],
                    'default' => [
                        ['fiche' => 'Besoin', 'question' => "De quoi avez-vous besoin\u{00A0}?", 'reponse_1' => 'De nouveaux bureaux', 'reponse_2' => 'D’une aide informatique', 'reponse_3' => 'D’un service d’accueil'],
                        ['fiche' => 'Équipe', 'question' => "Combien de personnes sont concernées\u{00A0}?", 'reponse_1' => 'Moins de 10', 'reponse_2' => 'De 10 à 35', 'reponse_3' => 'Plus de 35'],
                        ['fiche' => 'Secteur', 'question' => "Dans quelle zone\u{00A0}?", 'reponse_1' => 'Paris', 'reponse_2' => 'Île-de-France', 'reponse_3' => 'Une autre région'],
                        ['fiche' => 'Date', 'question' => "Pour quand\u{00A0}?", 'reponse_1' => 'Ce mois-ci', 'reponse_2' => 'Dans trois mois', 'reponse_3' => 'Cette année'],
                    ],
                ],
                'fin' => ['type' => 'textarea', 'label' => 'Dernier message', 'max' => 200, 'default' => 'Merci. La bonne personne reçoit votre demande et vous répond.'],
                'suite' => ['type' => 'text', 'label' => 'Fiche : suite à donner', 'max' => 120, 'default' => 'Transmettre la demande au commercial du secteur.'],
            ],
        ],
        'faq' => [
            'label' => 'Questions fréquentes',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 100, 'default' => 'Ce que vous vous demandez'],
                'questions' => [
                    'type' => 'list', 'label' => 'Questions',
                    'of' => [
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 160],
                        'reponse' => ['type' => 'textarea', 'label' => 'Réponse', 'max' => 400],
                    ],
                    'default' => [
                        ['question' => "Est-ce une vraie IA\u{00A0}?", 'reponse' => 'Non, cette démonstration suit un scénario écrit à l’avance. L’assistant installé sur votre site comprend les questions libres et répond avec vos informations.'],
                        ['question' => "Peut-il inventer une réponse\u{00A0}?", 'reponse' => 'Il s’appuie sur vos informations validées. Sans réponse sûre, il le dit et propose un rappel.'],
                        ['question' => "Où arrivent les demandes\u{00A0}?", 'reponse' => 'Dans votre messagerie, votre agenda ou votre outil de suivi. Nous le choisissons avec vous, puis nous testons l’ensemble.'],
                        ['question' => "Mes réponses sont-elles enregistrées\u{00A0}?", 'reponse' => 'Non, elles restent dans votre navigateur. Seul le formulaire plus bas nous est envoyé.'],
                        ['question' => "Combien coûte un assistant\u{00A0}?", 'reponse' => 'À partir de [prix:ai] HT. Le devis dépend des questions à traiter et des outils à relier.'],
                    ],
                ],
            ],
        ],
        'demande' => [
            'label' => 'Demande de devis',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 80, 'default' => "Et pour votre métier\u{00A0}?"],
                'intro' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 200, 'default' => 'Dites-nous quelles questions reviennent. Vous recevez un devis écrit, sans engagement.'],
                'label_nom' => ['type' => 'text', 'label' => 'Champ nom', 'max' => 60, 'default' => 'Votre nom'],
                'label_email' => ['type' => 'text', 'label' => 'Champ e-mail', 'max' => 60, 'default' => 'Votre e-mail'],
                'label_metier' => ['type' => 'text', 'label' => 'Champ métier', 'max' => 60, 'default' => 'Votre métier'],
                'label_metier_autre' => ['type' => 'text', 'label' => 'Choix autre métier', 'max' => 60, 'default' => 'Un autre métier'],
                'label_entreprise' => ['type' => 'text', 'label' => 'Champ entreprise', 'max' => 60, 'default' => 'Entreprise, facultatif'],
                'label_tel' => ['type' => 'text', 'label' => 'Champ téléphone', 'max' => 60, 'default' => 'Téléphone, facultatif'],
                'label_note' => ['type' => 'text', 'label' => 'Champ précisions', 'max' => 60, 'default' => 'Les questions de vos clients, facultatif'],
                'consentement' => ['type' => 'textarea', 'label' => 'Texte de consentement', 'max' => 240, 'default' => 'J’accepte que mes informations servent à répondre à ma demande.'],
                'bouton' => ['type' => 'text', 'label' => 'Bouton d’envoi', 'max' => 60, 'default' => 'Demander mon assistant'],
            ],
        ],
    ],
];
