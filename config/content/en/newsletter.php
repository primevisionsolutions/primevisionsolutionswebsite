<?php

declare(strict_types=1);

return [
    'referencement' => [
        'titre' => 'Newsletter – Prime Vision Solutions',
    ],
    'invitation' => [
        'titre' => 'Receive our newsletter',
        'texte' => 'We share advice for your website and your online business. Leave your email at the bottom of this page: a link will then let you confirm.',
        'bouton' => ['label' => 'Subscribe', 'url' => '#pied-newsletter'],
    ],
    'confirmation' => [
        'titre' => 'Confirm your subscription',
        'texte' => 'One more click and your email address will be subscribed to our newsletter.',
        'valider' => 'Confirm my subscription',
    ],
    'confirmee' => [
        'titre' => 'Your subscription is confirmed',
        'texte' => 'You will receive our next newsletter. You can unsubscribe at any time.',
        'bouton' => ['label' => 'Read the blog', 'url' => '/blog'],
    ],
    'desinscription' => [
        'titre' => 'Unsubscribe from our newsletter',
        'texte' => 'Your email address will no longer receive our newsletter.',
        'valider' => 'Unsubscribe',
    ],
    'desinscrite' => [
        'titre' => 'You have been unsubscribed',
        'texte' => 'You will no longer receive our newsletter. You can subscribe again whenever you like.',
        'bouton' => ['label' => 'Go to home page', 'url' => '/'],
    ],
    'expiree' => [
        'titre' => 'This link no longer works',
        'texte' => 'It has expired or has already been used. Subscribe again at the bottom of this page to receive a new link.',
        'bouton' => ['label' => 'Get a new link', 'url' => '#pied-newsletter'],
    ],
];
