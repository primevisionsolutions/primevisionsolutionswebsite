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
            ],
        ],
    ],
];
