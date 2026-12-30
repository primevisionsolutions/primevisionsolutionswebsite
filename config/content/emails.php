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
    ],
];
