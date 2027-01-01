<?php

declare(strict_types=1);

return [
    'page' => 'formulaires',
    'label' => 'Formulaires',
    'url' => '',
    'sections' => [
        'confirmations' => [
            'label' => 'Confirmations d’envoi',
            'fields' => [
                'demande_simple' => [
                    'type' => 'textarea',
                    'label' => 'Demande envoyée (sans référence)',
                    'max' => 300,
                    'default' => 'Votre demande est envoyée. Nous vous répondons par e-mail.',
                ],
                'demande_reference' => [
                    'type' => 'textarea',
                    'label' => 'Demande envoyée (avec {ref})',
                    'max' => 300,
                    'default' => 'Votre demande est envoyée. Référence : {ref}. Nous vous répondons par e-mail.',
                ],
                'candidature_reference' => [
                    'type' => 'textarea',
                    'label' => 'Candidature envoyée (avec {ref})',
                    'max' => 300,
                    'default' => 'Votre candidature est envoyée. Référence : {ref}. Un e-mail vous le confirme.',
                ],
                'newsletter' => [
                    'type' => 'textarea',
                    'label' => 'Inscription à la newsletter',
                    'max' => 300,
                    'default' => 'Vérifiez votre boîte : un lien confirme votre inscription.',
                ],
                'audit_termine' => [
                    'type' => 'text',
                    'label' => 'Fin d’analyse d’audit',
                    'max' => 160,
                    'default' => 'Analyse terminée.',
                ],
                'pdf_telecharge' => [
                    'type' => 'text',
                    'label' => 'Téléchargement du PDF',
                    'max' => 160,
                    'default' => 'Votre PDF est téléchargé.',
                ],
            ],
        ],
        'erreurs' => [
            'label' => 'Messages d’erreur',
            'fields' => [
                'echec_envoi' => [
                    'type' => 'textarea',
                    'label' => 'Échec d’envoi',
                    'max' => 300,
                    'default' => 'L’envoi n’a pas abouti. Réessayez, ou appelez-nous au [contact:telephone].',
                ],
                'trop_envois' => [
                    'type' => 'textarea',
                    'label' => 'Trop d’envois',
                    'max' => 300,
                    'default' => 'Vous avez envoyé plusieurs demandes. Réessayez dans quelques minutes.',
                ],
                'session_expiree' => [
                    'type' => 'textarea',
                    'label' => 'Session expirée',
                    'max' => 300,
                    'default' => 'La page est restée ouverte trop longtemps. Rechargez-la, puis envoyez de nouveau.',
                ],
                'nom' => [
                    'type' => 'text',
                    'label' => 'Nom manquant ou trop long',
                    'max' => 160,
                    'default' => 'Indiquez votre nom.',
                ],
                'email' => [
                    'type' => 'text',
                    'label' => 'E-mail invalide',
                    'max' => 160,
                    'default' => 'Indiquez une adresse e-mail valide.',
                ],
                'projet_court' => [
                    'type' => 'text',
                    'label' => 'Description de projet trop courte',
                    'max' => 200,
                    'default' => 'Décrivez votre projet en quelques mots (10 caractères minimum).',
                ],
                'projet_long' => [
                    'type' => 'text',
                    'label' => 'Description de projet trop longue',
                    'max' => 200,
                    'default' => 'Votre message est trop long (3 000 caractères maximum).',
                ],
                'consentement' => [
                    'type' => 'text',
                    'label' => 'Consentement non coché',
                    'max' => 200,
                    'default' => 'Cochez la case pour accepter le traitement de votre demande.',
                ],
                'verification' => [
                    'type' => 'text',
                    'label' => 'Échec de vérification anti-robot',
                    'max' => 200,
                    'default' => 'La vérification anti-robot a échoué. Rechargez la page puis réessayez.',
                ],
            ],
        ],
        'demande_page' => [
            'label' => 'Formulaire de bas de page',
            'fields' => [
                'titre' => [
                    'type' => 'text',
                    'label' => 'Titre',
                    'max' => 90,
                    'default' => 'Racontez-nous votre projet',
                ],
                'sous_titre' => [
                    'type' => 'textarea',
                    'label' => 'Sous-titre',
                    'max' => 240,
                    'default' => 'Quelques lignes suffisent. Nous revenons vers vous avec des questions précises.',
                ],
                'nom' => [
                    'type' => 'text',
                    'label' => 'Libellé du champ nom',
                    'max' => 60,
                    'default' => 'Votre nom',
                ],
                'email' => [
                    'type' => 'text',
                    'label' => 'Libellé du champ e-mail',
                    'max' => 60,
                    'default' => 'Votre e-mail',
                ],
                'projet' => [
                    'type' => 'text',
                    'label' => 'Libellé du champ projet',
                    'max' => 60,
                    'default' => 'Votre projet',
                ],
                'consentement' => [
                    'type' => 'textarea',
                    'label' => 'Texte de consentement',
                    'max' => 240,
                    'default' => 'J’accepte que mes informations servent à répondre à ma demande.',
                ],
                'bouton' => [
                    'type' => 'text',
                    'label' => 'Libellé du bouton d’envoi',
                    'max' => 60,
                    'default' => 'Envoyer ma demande',
                ],
            ],
        ],
        'demande_contact' => [
            'label' => 'Page Contact : messages d’erreur',
            'fields' => [
                'service' => [
                    'type' => 'text',
                    'label' => 'Service non choisi',
                    'max' => 200,
                    'default' => 'Choisissez un service pour continuer. En cas de doute, prenez le dernier.',
                ],
                'message' => [
                    'type' => 'text',
                    'label' => 'Projet manquant ou trop court',
                    'max' => 200,
                    'default' => 'Décrivez votre projet en une phrase ou deux.',
                ],
                'site' => [
                    'type' => 'text',
                    'label' => 'Adresse de site invalide',
                    'max' => 200,
                    'default' => 'Indiquez une adresse valide, par exemple https://www.monsite.fr.',
                ],
                'nom' => [
                    'type' => 'text',
                    'label' => 'Nom manquant',
                    'max' => 200,
                    'default' => 'Indiquez votre nom.',
                ],
                'email' => [
                    'type' => 'text',
                    'label' => 'E-mail invalide',
                    'max' => 200,
                    'default' => "Vérifiez votre e-mail. Exemple\u{00A0}: nom@entreprise.fr",
                ],
                'tel' => [
                    'type' => 'text',
                    'label' => 'Téléphone invalide',
                    'max' => 200,
                    'default' => 'Indiquez un numéro valide (chiffres, espaces, + . - ( ) uniquement).',
                ],
                'consentement' => [
                    'type' => 'text',
                    'label' => 'Consentement non coché',
                    'max' => 200,
                    'default' => 'Cochez cette case pour que nous puissions vous répondre.',
                ],
            ],
        ],
        'candidature' => [
            'label' => 'Candidature : messages d’erreur',
            'fields' => [
                'prenom' => [
                    'type' => 'text',
                    'label' => 'Prénom manquant ou trop long',
                    'max' => 160,
                    'default' => 'Indiquez votre prénom.',
                ],
                'nom' => [
                    'type' => 'text',
                    'label' => 'Nom manquant ou trop long',
                    'max' => 160,
                    'default' => 'Indiquez votre nom.',
                ],
                'email' => [
                    'type' => 'text',
                    'label' => 'E-mail invalide',
                    'max' => 200,
                    'default' => "Vérifiez votre e-mail. Exemple\u{00A0}: nom@entreprise.fr",
                ],
                'telephone' => [
                    'type' => 'text',
                    'label' => 'Téléphone invalide',
                    'max' => 200,
                    'default' => 'Indiquez un numéro valide (chiffres, espaces, + . - ( ) uniquement).',
                ],
                'message' => [
                    'type' => 'text',
                    'label' => 'Message trop long',
                    'max' => 200,
                    'default' => "Votre message est trop long (2\u{00A0}500 caractères maximum).",
                ],
                'cv_absent' => [
                    'type' => 'text',
                    'label' => 'CV absent',
                    'max' => 160,
                    'default' => 'Ajoutez votre CV.',
                ],
                'cv_format' => [
                    'type' => 'text',
                    'label' => 'CV au mauvais format',
                    'max' => 200,
                    'default' => 'Ce format n’est pas accepté. Choisissez un fichier PDF, DOC ou DOCX.',
                ],
                'cv_taille' => [
                    'type' => 'text',
                    'label' => 'CV trop lourd',
                    'max' => 200,
                    'default' => 'Ce fichier dépasse 5 Mo. Choisissez une version plus légère.',
                ],
                'cv_recu' => [
                    'type' => 'text',
                    'label' => 'CV non reçu',
                    'max' => 200,
                    'default' => 'Votre CV n’a pas pu être reçu. Choisissez-le de nouveau.',
                ],
                'consentement' => [
                    'type' => 'text',
                    'label' => 'Consentement non coché',
                    'max' => 200,
                    'default' => 'Cochez cette case pour que nous puissions étudier votre candidature.',
                ],
            ],
        ],
    ],
];
