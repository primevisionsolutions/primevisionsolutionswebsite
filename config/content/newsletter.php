<?php

declare(strict_types=1);

return [
    'page' => 'newsletter',
    'label' => 'Newsletter',
    'url' => '/newsletter',
    'sections' => [
        'referencement' => [
            'label' => 'Titre de l’onglet',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre de l’onglet', 'max' => 90, 'default' => 'Newsletter – Prime Vision Solutions'],
            ],
        ],
        'invitation' => [
            'label' => 'Sans lien',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Recevez notre lettre'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'Nous y partageons des conseils pour votre site et votre activité en ligne. Laissez votre e-mail en bas de cette page : un lien vous permet ensuite de confirmer.'],
                'bouton' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'S’inscrire', 'url' => '#pied-newsletter']],
            ],
        ],
        'confirmation' => [
            'label' => 'Lien de confirmation',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Confirmez votre inscription'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'Encore un clic, et votre adresse sera inscrite à notre lettre.'],
                'valider' => ['type' => 'text', 'label' => 'Bouton', 'max' => 40, 'default' => 'Confirmer mon inscription'],
            ],
        ],
        'confirmee' => [
            'label' => 'Inscription confirmée',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Votre inscription est confirmée'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'Vous recevrez notre prochaine lettre. Vous pouvez vous désinscrire à tout moment.'],
                'bouton' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'Lire le blog', 'url' => '/blog']],
            ],
        ],
        'desinscription' => [
            'label' => 'Lien de désinscription',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Se désinscrire de la lettre'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'Votre adresse ne recevra plus notre lettre.'],
                'valider' => ['type' => 'text', 'label' => 'Bouton', 'max' => 40, 'default' => 'Me désinscrire'],
            ],
        ],
        'desinscrite' => [
            'label' => 'Désinscription faite',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Votre désinscription est faite'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'Vous ne recevrez plus notre lettre. Vous pouvez vous réinscrire quand vous le souhaitez.'],
                'bouton' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'Aller à l’accueil', 'url' => '/']],
            ],
        ],
        'expiree' => [
            'label' => 'Lien expiré',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Ce lien ne fonctionne plus'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'Il a expiré ou a déjà été utilisé. Inscrivez-vous de nouveau en bas de cette page pour recevoir un nouveau lien.'],
                'bouton' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'Recevoir un nouveau lien', 'url' => '#pied-newsletter']],
            ],
        ],
    ],
];
