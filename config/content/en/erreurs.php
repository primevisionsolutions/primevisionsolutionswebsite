<?php

declare(strict_types=1);

return [
    'introuvable' => [
        'titre_google' => 'Page not found – Prime Vision Solutions',
        'titre' => 'This page does not exist',
        'texte' => 'The address may contain a typo, or the page may have moved. Go back to the home page or choose a section.',
        'bouton' => ['label' => 'Go to home page', 'url' => '/'],
    ],
    'interne' => [
        'titre_google' => 'Site error – Prime Vision Solutions',
        'titre' => 'This page cannot be displayed',
        'texte' => 'An error occurred on our side. Please try again in a few minutes, or call us on [contact:telephone].',
        'bouton' => ['label' => 'Go to home page', 'url' => '/'],
    ],
    'liens' => [
        'liste' => [
            ['lien' => ['label' => 'Our services', 'url' => '/services']],
            ['lien' => ['label' => 'Our pricing', 'url' => '/tarifs']],
            ['lien' => ['label' => 'Our portfolio', 'url' => '/realisations']],
            ['lien' => ['label' => 'Contact us', 'url' => '/contact']],
        ],
    ],
];
