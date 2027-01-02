<?php

declare(strict_types=1);

return [
    'page' => 'erreurs',
    'label' => 'Pages d’erreur',
    'url' => '',
    'sections' => [
        'introuvable' => [
            'label' => 'Page introuvable (404)',
            'fields' => [
                'titre_google' => ['type' => 'text', 'label' => 'Titre de l’onglet', 'max' => 90, 'default' => 'Page introuvable – Prime Vision Solutions'],
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'Cette page n’existe pas'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'L’adresse contient peut-être une erreur, ou la page a été déplacée. Repartez de l’accueil ou choisissez une rubrique.'],
                'bouton' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'Aller à l’accueil', 'url' => '/']],
            ],
        ],
        'interne' => [
            'label' => 'Erreur du site (500)',
            'fields' => [
                'titre_google' => ['type' => 'text', 'label' => 'Titre de l’onglet', 'max' => 90, 'default' => 'Erreur du site – Prime Vision Solutions'],
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90, 'default' => 'La page ne s’affiche pas'],
                'texte' => ['type' => 'textarea', 'label' => 'Texte', 'max' => 300, 'default' => 'Une erreur s’est produite de notre côté. Réessayez dans quelques minutes, ou appelez-nous au [contact:telephone].'],
                'bouton' => ['type' => 'link', 'label' => 'Bouton', 'max' => 40, 'default' => ['label' => 'Aller à l’accueil', 'url' => '/']],
            ],
        ],
        'liens' => [
            'label' => 'Liens proposés',
            'fields' => [
                'liste' => [
                    'type' => 'list', 'label' => 'Liens',
                    'of' => ['lien' => ['type' => 'link', 'label' => 'Lien', 'max' => 80]],
                    'default' => [
                        ['lien' => ['label' => 'Nos services', 'url' => '/services']],
                        ['lien' => ['label' => 'Nos tarifs', 'url' => '/tarifs']],
                        ['lien' => ['label' => 'Nos réalisations', 'url' => '/realisations']],
                        ['lien' => ['label' => 'Nous contacter', 'url' => '/contact']],
                    ],
                ],
            ],
        ],
    ],
];
