<?php

declare(strict_types=1);

return [
    'page' => 'emails',
    'label' => 'E-mails automatiques',
    'url' => '',
    'sections' => [
        'demande' => [
            'label' => 'Notification de demande',
            'fields' => [
                'objet' => [
                    'type' => 'text',
                    'label' => 'Objet',
                    'max' => 160,
                    'default' => 'Nouvelle demande : {reference}',
                ],
                'introduction' => [
                    'type' => 'textarea',
                    'label' => 'Introduction',
                    'max' => 400,
                    'default' => 'Une nouvelle demande a été enregistrée sur le site.',
                ],
                'pied' => [
                    'type' => 'text',
                    'label' => 'Pied de page',
                    'max' => 200,
                    'default' => 'Prime Vision Solutions',
                ],
            ],
        ],
        'newsletter' => [
            'label' => 'Confirmation de newsletter',
            'fields' => [
                'objet' => [
                    'type' => 'text',
                    'label' => 'Objet',
                    'max' => 160,
                    'default' => 'Confirmez votre inscription à la newsletter',
                ],
                'corps' => [
                    'type' => 'textarea',
                    'label' => 'Message',
                    'max' => 1200,
                    'default' => "Bonjour,\nUne inscription à la newsletter de Prime Vision Solutions a été demandée pour cette adresse.\nPour la confirmer, ouvrez ce lien : {lien}\nSi vous n’êtes pas à l’origine de cette demande, ignorez ce message : vous ne recevrez pas la newsletter.",
                ],
            ],
        ],
        'candidature_equipe' => [
            'label' => 'Notification de candidature (agence)',
            'fields' => [
                'objet' => [
                    'type' => 'text',
                    'label' => 'Objet',
                    'max' => 160,
                    'default' => 'Nouvelle candidature : {reference}',
                ],
                'introduction' => [
                    'type' => 'textarea',
                    'label' => 'Introduction',
                    'max' => 400,
                    'default' => 'Une nouvelle candidature a été enregistrée sur le site.',
                ],
                'cv_note' => [
                    'type' => 'text',
                    'label' => 'Mention du CV',
                    'max' => 200,
                    'default' => 'Le CV est disponible dans le dashboard.',
                ],
                'pied' => [
                    'type' => 'text',
                    'label' => 'Pied de page',
                    'max' => 200,
                    'default' => 'Prime Vision Solutions',
                ],
            ],
        ],
        'candidature_candidat' => [
            'label' => 'Confirmation de candidature (candidat)',
            'fields' => [
                'objet' => [
                    'type' => 'text',
                    'label' => 'Objet',
                    'max' => 160,
                    'default' => 'Votre candidature est bien reçue : {reference}',
                ],
                'corps' => [
                    'type' => 'textarea',
                    'label' => 'Message',
                    'max' => 1200,
                    'default' => "Bonjour {prenom},\nNous avons bien reçu votre candidature pour le poste «\u{00A0}{poste}\u{00A0}».\nVotre référence : {reference}.\nNous l’étudions et nous revenons vers vous par e-mail ou par téléphone.",
                ],
                'pied' => [
                    'type' => 'text',
                    'label' => 'Pied de page',
                    'max' => 200,
                    'default' => 'Prime Vision Solutions',
                ],
            ],
        ],
        'audit_resume' => [
            'label' => 'Résumé d’audit dans la demande',
            'fields' => [
                'titre' => [
                    'type' => 'text',
                    'label' => 'Titre du résumé',
                    'max' => 100,
                    'default' => 'Résumé de l’audit',
                ],
                'site' => [
                    'type' => 'text',
                    'label' => 'Libellé du site',
                    'max' => 60,
                    'default' => 'Site',
                ],
                'note' => [
                    'type' => 'text',
                    'label' => 'Libellé de la note',
                    'max' => 60,
                    'default' => 'Note',
                ],
                'domaines' => [
                    'type' => 'text',
                    'label' => 'Libellé des domaines',
                    'max' => 60,
                    'default' => 'Domaines',
                ],
                'priorites' => [
                    'type' => 'text',
                    'label' => 'Libellé des priorités',
                    'max' => 60,
                    'default' => 'Trois priorités',
                ],
                'aucune_priorite' => [
                    'type' => 'text',
                    'label' => 'Aucune priorité',
                    'max' => 100,
                    'default' => 'Aucun point urgent.',
                ],
                'priorite_visiteur' => [
                    'type' => 'text',
                    'label' => 'Libellé de la priorité saisie',
                    'max' => 80,
                    'default' => 'Priorité indiquée',
                ],
            ],
        ],
        'estimation_resume' => [
            'label' => 'Résumé d’estimation dans la demande',
            'fields' => [
                'titre' => [
                    'type' => 'text',
                    'label' => 'Titre du résumé',
                    'max' => 100,
                    'default' => 'Estimation du simulateur',
                ],
                'projet' => [
                    'type' => 'text',
                    'label' => 'Libellé du projet',
                    'max' => 60,
                    'default' => 'Projet',
                ],
                'detail' => [
                    'type' => 'text',
                    'label' => 'Libellé du détail',
                    'max' => 60,
                    'default' => 'Détail',
                ],
                'compris' => [
                    'type' => 'text',
                    'label' => 'Libellé d’un élément compris',
                    'max' => 40,
                    'default' => 'Compris',
                ],
                'fourchette' => [
                    'type' => 'text',
                    'label' => 'Libellé de la fourchette HT',
                    'max' => 60,
                    'default' => 'Fourchette HT',
                ],
                'delai' => [
                    'type' => 'text',
                    'label' => 'Libellé du délai',
                    'max' => 60,
                    'default' => 'Délai',
                ],
                'suivi' => [
                    'type' => 'text',
                    'label' => 'Libellé du suivi',
                    'max' => 60,
                    'default' => 'Suivi',
                ],
                'sans_forfait' => [
                    'type' => 'text',
                    'label' => 'Sans forfait',
                    'max' => 60,
                    'default' => 'Sans forfait',
                ],
                'note_visiteur' => [
                    'type' => 'text',
                    'label' => 'Libellé des précisions',
                    'max' => 80,
                    'default' => 'Précisions',
                ],
            ],
        ],
        'application_resume' => [
            'label' => 'Résumé d’application mobile dans la demande',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre du résumé', 'max' => 100, 'default' => 'Estimation d’une application mobile'],
                'application' => ['type' => 'text', 'label' => 'Libellé de l’application', 'max' => 60, 'default' => 'Application'],
                'taille' => ['type' => 'text', 'label' => 'Libellé de la taille', 'max' => 60, 'default' => 'Taille'],
                'technique' => ['type' => 'text', 'label' => 'Libellé de la technique', 'max' => 60, 'default' => 'Technique'],
                'fonctions' => ['type' => 'text', 'label' => 'Libellé des fonctions', 'max' => 60, 'default' => 'Fonctions'],
                'aucune' => ['type' => 'text', 'label' => 'Aucune fonction', 'max' => 40, 'default' => 'Aucune'],
                'publication' => ['type' => 'text', 'label' => 'Libellé de la publication', 'max' => 60, 'default' => 'Publication sur les magasins'],
                'apparence' => ['type' => 'text', 'label' => 'Libellé de l’apparence', 'max' => 60, 'default' => 'Apparence'],
                'clair' => ['type' => 'text', 'label' => 'Mode clair', 'max' => 30, 'default' => 'mode clair'],
                'sombre' => ['type' => 'text', 'label' => 'Mode sombre', 'max' => 30, 'default' => 'mode sombre'],
                'oui' => ['type' => 'text', 'label' => 'Oui', 'max' => 10, 'default' => 'Oui'],
                'non' => ['type' => 'text', 'label' => 'Non', 'max' => 10, 'default' => 'Non'],
                'fourchette' => ['type' => 'text', 'label' => 'Libellé de la fourchette', 'max' => 60, 'default' => 'Fourchette HT'],
                'delai' => ['type' => 'text', 'label' => 'Libellé du délai', 'max' => 60, 'default' => 'Délai'],
                'note_visiteur' => ['type' => 'text', 'label' => 'Libellé des précisions', 'max' => 60, 'default' => 'Précisions du visiteur'],
            ],
        ],
        'demo_resume' => [
            'label' => 'Résumé de la démonstration IA dans la demande',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre du résumé', 'max' => 100, 'default' => 'Demande d’assistant, depuis la démonstration IA'],
                'metier' => ['type' => 'text', 'label' => 'Libellé du métier', 'max' => 60, 'default' => 'Métier'],
                'note_visiteur' => ['type' => 'text', 'label' => 'Libellé des précisions', 'max' => 60, 'default' => 'Questions de ses clients'],
            ],
        ],
        'style_resume' => [
            'label' => 'Résumé de style dans la demande',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre du résumé', 'max' => 100, 'default' => 'Style choisi dans le configurateur'],
                'projet' => ['type' => 'text', 'label' => 'Libellé du type de projet', 'max' => 60, 'default' => 'Type de projet'],
                'note_visiteur' => ['type' => 'text', 'label' => 'Libellé des précisions', 'max' => 60, 'default' => 'Précisions du visiteur'],
            ],
        ],
    ],
];
